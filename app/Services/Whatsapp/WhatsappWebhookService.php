<?php

namespace App\Services\Whatsapp;

use App\Constants\WhatsappConversationConstant;
use App\Constants\WhatsappMessageConstant;
use App\Constants\WhatsappSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\PhoneNumberHelper;
use App\Jobs\Whatsapp\ProcessWhatsappConversationJob;
use App\Constants\WhatsappBotConstant;
use App\Models\TenantIntegration;
use App\Repositories\TenantIntegration\TenantIntegrationRepository;
use App\Repositories\WhatsappBot\WhatsappBotRepository;
use App\Repositories\WhatsappConversation\WhatsappConversationRepository;
use App\Repositories\WhatsappMessage\WhatsappMessageRepository;
use App\Repositories\WhatsappSetting\WhatsappSettingRepository;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Throwable;

class WhatsappWebhookService
{
    protected TenantIntegrationRepository $tenantIntegrationRepository;
    protected WhatsappConversationRepository $whatsappConversationRepository;
    protected WhatsappMessageRepository $whatsappMessageRepository;
    protected WhatsappSettingRepository $whatsappSettingRepository;
    protected WhatsappBotRepository $whatsappBotRepository;
    protected WhatsappCloudService $whatsappCloudService;

    /**
     * @param TenantIntegrationRepository $tenantIntegrationRepository
     * @param WhatsappConversationRepository $whatsappConversationRepository
     * @param WhatsappMessageRepository $whatsappMessageRepository
     * @param WhatsappSettingRepository $whatsappSettingRepository
     * @param WhatsappBotRepository $whatsappBotRepository
     * @param WhatsappCloudService $whatsappCloudService
     */
    public function __construct(
        TenantIntegrationRepository    $tenantIntegrationRepository,
        WhatsappConversationRepository $whatsappConversationRepository,
        WhatsappMessageRepository      $whatsappMessageRepository,
        WhatsappSettingRepository      $whatsappSettingRepository,
        WhatsappBotRepository          $whatsappBotRepository,
        WhatsappCloudService           $whatsappCloudService
    )
    {
        $this->tenantIntegrationRepository = $tenantIntegrationRepository;
        $this->whatsappConversationRepository = $whatsappConversationRepository;
        $this->whatsappMessageRepository = $whatsappMessageRepository;
        $this->whatsappSettingRepository = $whatsappSettingRepository;
        $this->whatsappBotRepository = $whatsappBotRepository;
        $this->whatsappCloudService = $whatsappCloudService;
    }

    /**
     *
     * Summary: Answer Meta's webhook verification: return the challenge when the verify token
     * matches a business's WhatsApp integration, otherwise a 403
     *
     * @param string|null $mode
     * @param string|null $verifyToken
     * @param string|null $challenge
     * @return string
     * @throws Exception
     */
    public function verify(string|null $mode, string|null $verifyToken, string|null $challenge): string
    {
        try {
            if ($mode !== 'subscribe' || !$verifyToken || $challenge === null) {
                throw new Exception('Webhook verification failed.', 403);
            }

            foreach ($this->tenantIntegrationRepository->activeWhatsappIntegrations() as $integration) {
                $savedToken = (string)($integration->credentials['verify_token'] ?? '');

                if ($savedToken !== '' && hash_equals($savedToken, $verifyToken)) {
                    return $challenge;
                }
            }

            throw new Exception('Webhook verification failed.', 403);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while verifying the whatsapp webhook-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Take in a webhook from Meta: check its signature with the app secret of the business
     * whose number was messaged, save the customers' messages, update the delivery status of our
     * replies, and queue each chat that got a message for the bot. The business always comes from
     * the WhatsApp number that was messaged, never from the message
     *
     * @param string $rawBody
     * @param string|null $signatureHeader
     * @return void
     * @throws Throwable
     */
    public function handle(string $rawBody, string|null $signatureHeader): void
    {
        try {
            $payload = json_decode($rawBody, true);

            if (!is_array($payload) || ($payload['object'] ?? null) !== 'whatsapp_business_account') {
                return;
            }

            // First find and check every business the webhook is for, so nothing is saved from a
            // request that isn't signed by Meta
            $changes = [];
            $integrations = [];

            foreach ($payload['entry'] ?? [] as $entry) {
                foreach ($entry['changes'] ?? [] as $change) {
                    $value = $change['value'] ?? [];
                    $phoneNumberId = (string)($value['metadata']['phone_number_id'] ?? '');

                    if (($change['field'] ?? null) !== 'messages' || $phoneNumberId === '') {
                        continue;
                    }

                    if (!array_key_exists($phoneNumberId, $integrations)) {
                        $integration = $this->tenantIntegrationRepository
                            ->findActiveWhatsappByPhoneNumberId($phoneNumberId);

                        if ($integration && !$this->whatsappCloudService->hasValidSignature(
                                $rawBody,
                                $signatureHeader,
                                (string)($integration->credentials['app_secret'] ?? '')
                            )) {
                            throw new Exception('Invalid webhook signature.', 403);
                        }

                        $integrations[$phoneNumberId] = $integration;
                    }

                    if ($integrations[$phoneNumberId]) {
                        $changes[] = [$integrations[$phoneNumberId], $value];
                    }
                }
            }

            $conversationIds = [];

            foreach ($changes as [$integration, $value]) {
                $names = [];
                foreach ($value['contacts'] ?? [] as $contact) {
                    if (isset($contact['wa_id'])) {
                        $names[(string)$contact['wa_id']] = $contact['profile']['name'] ?? null;
                    }
                }

                foreach ($value['messages'] ?? [] as $message) {
                    $conversationId = $this->receive($integration, $message, $names);

                    if ($conversationId !== null) {
                        $conversationIds[$conversationId] = true;
                    }
                }

                foreach ($value['statuses'] ?? [] as $status) {
                    $this->updateDeliveryStatus($integration, $status);
                }
            }

            foreach (array_keys($conversationIds) as $conversationId) {
                ProcessWhatsappConversationJob::dispatch($conversationId)
                    ->delay(now()->addSeconds(WhatsappBotConstant::REPLY_DELAY_SECONDS));
            }

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while handling the whatsapp webhook-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Save a customer's message in their chat (starting the chat on their first message)
     * and return the chat's ID, or null when it is ignored (a reaction, or a repeat of a webhook)
     *
     * @param TenantIntegration $integration
     * @param array $message
     * @param array<string, string|null> $names
     * @return int|null
     * @throws Throwable
     */
    private function receive(TenantIntegration $integration, array $message, array $names): int|null
    {
        try {
            DB::beginTransaction();

            $waId = (string)($message['from'] ?? '');
            $waMessageId = (string)($message['id'] ?? '');
            $type = (string)($message['type'] ?? '');

            if ($waId === '' || $waMessageId === '' || $type === 'reaction'
                || $this->whatsappMessageRepository->findByWaMessageId($waMessageId)) {
                DB::commit();

                return null;
            }

            $tenantId = $integration->tenant_id;
            $isLive = $this->whatsappSettingRepository->show($tenantId)->bot_mode
                === WhatsappSettingConstant::BOT_MODE_LIVE;
            $openStatus = $isLive
                ? WhatsappConversationConstant::STATUS_BOT
                : WhatsappConversationConstant::STATUS_WAITING_STAFF;

            $receivedAt = isset($message['timestamp'])
                ? Carbon::createFromTimestamp((int)$message['timestamp'])->min(now())
                : now();

            $conversation = $this->whatsappConversationRepository->findByWaIdForUpdate($tenantId, $waId);
            $phone = PhoneNumberHelper::normalize($waId) ?? $waId;

            if (!$conversation) {
                $conversation = $this->whatsappConversationRepository->store([
                    'tenant_id' => $tenantId,
                    'customer_id' => $this->whatsappBotRepository->customerByPhone($tenantId, $phone)?->id,
                    'wa_id' => $waId,
                    'phone' => $phone,
                    'contact_name' => $names[$waId] ?? null,
                    'status' => $openStatus,
                ]);
            }

            $this->whatsappMessageRepository->store(array_merge($this->parse($message), [
                'tenant_id' => $tenantId,
                'whatsapp_conversation_id' => $conversation->id,
                'wa_message_id' => $waMessageId,
                'direction' => WhatsappMessageConstant::DIRECTION_IN,
                'sender' => WhatsappMessageConstant::SENDER_CUSTOMER,
                'status' => WhatsappMessageConstant::STATUS_RECEIVED,
                'created_at' => $receivedAt,
            ]));

            // A closed chat opens again; a chat the bot was answering goes to staff when the bot
            // has since been turned off
            $status = $conversation->status;
            if ($status === WhatsappConversationConstant::STATUS_CLOSED
                || ($status === WhatsappConversationConstant::STATUS_BOT && !$isLive)) {
                $status = $openStatus;
            }

            $this->whatsappConversationRepository->update($conversation, [
                'customer_id' => $conversation->customer_id
                    ?? $this->whatsappBotRepository->customerByPhone($tenantId, $phone)?->id,
                'contact_name' => $names[$waId] ?? null,
                'status' => $status,
                'unread_count' => $conversation->unread_count + 1,
                'last_message_at' => $conversation->last_message_at?->max($receivedAt) ?? $receivedAt,
                'last_inbound_at' => $conversation->last_inbound_at?->max($receivedAt) ?? $receivedAt,
            ]);

            DB::commit();

            return $conversation->id;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while receiving a whatsapp message-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Record what WhatsApp says happened to one of our replies (sent, delivered, read,
     * failed); a status never moves back
     *
     * @param TenantIntegration $integration
     * @param array $status
     * @return void
     * @throws Exception
     */
    private function updateDeliveryStatus(TenantIntegration $integration, array $status): void
    {
        $message = $this->whatsappMessageRepository->findByWaMessageId((string)($status['id'] ?? ''));
        $newStatus = (string)($status['status'] ?? '');

        if (!$message || $message->tenant_id !== $integration->tenant_id
            || !isset(WhatsappMessageConstant::STATUS_RANK[$newStatus])
            || (WhatsappMessageConstant::STATUS_RANK[$message->status] ?? 0)
            >= WhatsappMessageConstant::STATUS_RANK[$newStatus]) {
            return;
        }

        $error = null;
        if ($newStatus === WhatsappMessageConstant::STATUS_FAILED) {
            $firstError = $status['errors'][0] ?? [];
            $error = mb_substr(trim(($firstError['title'] ?? 'Failed')
                . (isset($firstError['error_data']['details']) ? ': ' . $firstError['error_data']['details'] : '')
                . (isset($firstError['code']) ? ' (code ' . $firstError['code'] . ')' : '')), 0, 500);
        }

        $this->whatsappMessageRepository->update($message, [
            'status' => $newStatus,
            'error' => $error,
        ]);
    }

    /**
     *
     * Summary: The type, text and file details of a message from the customer
     *
     * @param array $message
     * @return array<string, string|null>
     */
    private function parse(array $message): array
    {
        $type = (string)($message['type'] ?? '');

        if (in_array($type, WhatsappMessageConstant::MEDIA_TYPES, true)) {
            $media = $message[$type] ?? [];

            return [
                'type' => $type,
                'body' => $media['caption'] ?? null,
                'media_id' => isset($media['id']) ? (string)$media['id'] : null,
                'media_mime' => $media['mime_type'] ?? null,
                'media_name' => $media['filename'] ?? null,
            ];
        }

        return match ($type) {
            WhatsappMessageConstant::TYPE_TEXT => [
                'type' => WhatsappMessageConstant::TYPE_TEXT,
                'body' => $message['text']['body'] ?? '',
            ],
            // A tapped button or list choice is what the customer said
            'interactive' => [
                'type' => WhatsappMessageConstant::TYPE_TEXT,
                'body' => $message['interactive']['button_reply']['title']
                    ?? $message['interactive']['list_reply']['title'] ?? '',
            ],
            'button' => [
                'type' => WhatsappMessageConstant::TYPE_TEXT,
                'body' => $message['button']['text'] ?? '',
            ],
            WhatsappMessageConstant::TYPE_LOCATION => [
                'type' => WhatsappMessageConstant::TYPE_LOCATION,
                'body' => trim(implode(', ', array_filter([
                        $message['location']['name'] ?? null,
                        $message['location']['address'] ?? null,
                    ])) . ' (' . ($message['location']['latitude'] ?? '?') . ', '
                    . ($message['location']['longitude'] ?? '?') . ')'),
            ],
            WhatsappMessageConstant::TYPE_CONTACTS => [
                'type' => WhatsappMessageConstant::TYPE_CONTACTS,
                'body' => implode('; ', array_map(
                    fn($contact) => trim(($contact['name']['formatted_name'] ?? '') . ' '
                        . implode(', ', array_column($contact['phones'] ?? [], 'phone'))),
                    $message['contacts'] ?? []
                )),
            ],
            default => [
                'type' => WhatsappMessageConstant::TYPE_UNSUPPORTED,
                'body' => null,
            ],
        };
    }
}
