<?php

namespace App\Services\WhatsappConversation;

use App\Constants\TenantIntegrationConstant;
use App\Constants\WhatsappConversationConstant;
use App\Constants\WhatsappMessageConstant;
use App\Constants\WhatsappSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Repositories\TenantIntegration\TenantIntegrationRepository;
use App\Repositories\WhatsappConversation\WhatsappConversationRepository;
use App\Repositories\WhatsappMessage\WhatsappMessageRepository;
use App\Repositories\WhatsappSetting\WhatsappSettingRepository;
use App\Services\Whatsapp\WhatsappCloudService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class WhatsappConversationService
{
    protected WhatsappConversationRepository $whatsappConversationRepository;
    protected WhatsappMessageRepository $whatsappMessageRepository;
    protected WhatsappSettingRepository $whatsappSettingRepository;
    protected TenantIntegrationRepository $tenantIntegrationRepository;
    protected WhatsappCloudService $whatsappCloudService;

    /**
     * @param WhatsappConversationRepository $whatsappConversationRepository
     * @param WhatsappMessageRepository $whatsappMessageRepository
     * @param WhatsappSettingRepository $whatsappSettingRepository
     * @param TenantIntegrationRepository $tenantIntegrationRepository
     * @param WhatsappCloudService $whatsappCloudService
     */
    public function __construct(
        WhatsappConversationRepository $whatsappConversationRepository,
        WhatsappMessageRepository      $whatsappMessageRepository,
        WhatsappSettingRepository      $whatsappSettingRepository,
        TenantIntegrationRepository    $tenantIntegrationRepository,
        WhatsappCloudService           $whatsappCloudService
    )
    {
        $this->whatsappConversationRepository = $whatsappConversationRepository;
        $this->whatsappMessageRepository = $whatsappMessageRepository;
        $this->whatsappSettingRepository = $whatsappSettingRepository;
        $this->tenantIntegrationRepository = $tenantIntegrationRepository;
        $this->whatsappCloudService = $whatsappCloudService;
    }

    /**
     *
     * Summary: Retrieve all Whatsapp chats
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $search = $search ?? [];
            $search['tenant_id'] = TenantContextHelper::requireTenantId();

            return $this->whatsappConversationRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching whatsapp conversations-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific Whatsapp chat
     *
     * @param int $whatsappConversationId
     * @return WhatsappConversation
     * @throws Exception
     */
    public function show(int $whatsappConversationId): WhatsappConversation
    {
        try {
            $conversation = $this->whatsappConversationRepository->show(
                TenantContextHelper::requireTenantId(),
                $whatsappConversationId
            );

            if ($conversation->unread_count > 0) {
                $this->whatsappConversationRepository->update($conversation, ['unread_count' => 0]);
            }

            $conversation->setRelation('messages', $this->whatsappMessageRepository->latest(
                $conversation->id,
                WhatsappConversationConstant::MESSAGES_LIMIT
            ));

            return $conversation;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp conversation-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Count the current tenant's chats by status, and those with unread messages
     *
     * @return array{statuses: array<int, int>, unread: int}
     * @throws Exception
     */
    public function summary(): array
    {
        try {
            $summary = $this->whatsappConversationRepository->summary(TenantContextHelper::requireTenantId());

            $statuses = [];
            foreach (array_keys(WhatsappConversationConstant::STATUSES) as $status) {
                $statuses[$status] = $summary['by_status'][$status] ?? 0;
            }

            return [
                'statuses' => $statuses,
                'unread' => $summary['unread'],
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting whatsapp conversations-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Take a chat over (the bot stops answering it), give it back to the bot, or close it
     *
     * @param int $whatsappConversationId
     * @param array $whatsappConversationData
     * @return WhatsappConversation
     * @throws Throwable
     */
    public function updateStatus(int $whatsappConversationId, array $whatsappConversationData): WhatsappConversation
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();
            $this->whatsappConversationRepository->show($tenantId, $whatsappConversationId);
            $conversation = $this->whatsappConversationRepository->showForUpdate($whatsappConversationId);
            $status = (int)$whatsappConversationData['status'];

            if ($status === WhatsappConversationConstant::STATUS_BOT
                && $this->whatsappSettingRepository->show($tenantId)->bot_mode !== WhatsappSettingConstant::BOT_MODE_LIVE) {
                throw ValidationException::withMessages([
                    'status' => 'The bot is not live. Set it to Live in WhatsApp settings first.',
                ]);
            }

            $conversationData = ['status' => $status];

            if ($status === WhatsappConversationConstant::STATUS_WITH_STAFF && $conversation->assigned_to === null) {
                $conversationData['assigned_to'] = Auth::id();
            }

            if ($status === WhatsappConversationConstant::STATUS_BOT) {
                $conversationData['handoff_reason'] = null;
                $conversationData['handed_off_at'] = null;
                $conversationData['assigned_to'] = null;
            }

            if ($status === WhatsappConversationConstant::STATUS_CLOSED) {
                $conversationData['unread_count'] = 0;
            }

            $conversation = $this->whatsappConversationRepository->update($conversation, $conversationData);

            DB::commit();

            return $conversation;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the whatsapp conversation status-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Send a staff reply to the customer. Only within 24 hours of the customer's last
     * message (WhatsApp's rule); the chat moves to staff, so the bot stops answering it
     *
     * @param int $whatsappConversationId
     * @param array $whatsappMessageData
     * @return WhatsappMessage
     * @throws Throwable
     */
    public function reply(int $whatsappConversationId, array $whatsappMessageData): WhatsappMessage
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();
            $conversation = $this->whatsappConversationRepository->show($tenantId, $whatsappConversationId);

            if (!$conversation->can_reply) {
                throw ValidationException::withMessages([
                    'body' => 'More than 24 hours have passed since the customer\'s last message. WhatsApp only '
                        . 'allows a reply after they message again.',
                ]);
            }

            $whatsapp = $this->tenantIntegrationRepository->findActiveByProvider(
                $tenantId,
                TenantIntegrationConstant::PROVIDER_WHATSAPP_CLOUD
            );

            if (!$whatsapp) {
                throw ValidationException::withMessages([
                    'body' => 'WhatsApp is not connected. Connect it in Settings > Integrations.',
                ]);
            }

            try {
                $waMessageId = $this->whatsappCloudService->sendText(
                    $whatsapp,
                    $conversation->wa_id,
                    $whatsappMessageData['body']
                );

            } catch (Exception $exception) {
                throw ValidationException::withMessages(['body' => $exception->getMessage()]);
            }

            return $this->saveReply($conversation->id, $waMessageId, $whatsappMessageData['body']);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while sending a whatsapp reply-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The stored file of a photo or file the customer sent
     *
     * @param int $whatsappConversationId
     * @param int $whatsappMessageId
     * @return array{path: string, name: string, mime_type: string|null, viewable: bool}
     * @throws Exception
     */
    public function media(int $whatsappConversationId, int $whatsappMessageId): array
    {
        try {
            $message = $this->whatsappMessageRepository->show(
                TenantContextHelper::requireTenantId(),
                $whatsappConversationId,
                $whatsappMessageId
            );

            $disk = Storage::disk('local');

            if ($message->media_path === null || !$disk->exists($message->media_path)) {
                throw new ModelNotFoundException('The file is not available.');
            }

            return [
                'path' => $disk->path($message->media_path),
                'name' => $message->media_name ?: basename($message->media_path),
                'mime_type' => $message->media_mime,
                'viewable' => $message->is_viewable,
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp file-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Save a sent staff reply and move the chat to staff
     *
     * @param int $whatsappConversationId
     * @param string $waMessageId
     * @param string $body
     * @return WhatsappMessage
     * @throws Throwable
     */
    private function saveReply(int $whatsappConversationId, string $waMessageId, string $body): WhatsappMessage
    {
        try {
            DB::beginTransaction();

            $conversation = $this->whatsappConversationRepository->showForUpdate($whatsappConversationId);

            $message = $this->whatsappMessageRepository->store([
                'tenant_id' => $conversation->tenant_id,
                'whatsapp_conversation_id' => $conversation->id,
                'wa_message_id' => $waMessageId,
                'direction' => WhatsappMessageConstant::DIRECTION_OUT,
                'sender' => WhatsappMessageConstant::SENDER_STAFF,
                'sent_by' => Auth::id(),
                'type' => WhatsappMessageConstant::TYPE_TEXT,
                'body' => $body,
                'status' => WhatsappMessageConstant::STATUS_SENT,
            ]);

            $this->whatsappConversationRepository->update($conversation, [
                'status' => WhatsappConversationConstant::STATUS_WITH_STAFF,
                'assigned_to' => $conversation->assigned_to ?? Auth::id(),
                'unread_count' => 0,
                'last_message_at' => now(),
            ]);

            DB::commit();

            return $message;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while saving a whatsapp reply-(service): '
            );

            throw $exception;
        }
    }
}
