<?php

namespace App\Services\Whatsapp;

use Anthropic\Client;
use App\Constants\TenantIntegrationConstant;
use App\Constants\TenantSettingConstant;
use App\Constants\WhatsappBotConstant;
use App\Constants\WhatsappConversationConstant;
use App\Constants\WhatsappMessageConstant;
use App\Constants\WhatsappSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\TenantIntegration;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Repositories\TenantIntegration\TenantIntegrationRepository;
use App\Repositories\WhatsappConversation\WhatsappConversationRepository;
use App\Repositories\WhatsappMessage\WhatsappMessageRepository;
use App\Repositories\WhatsappSetting\WhatsappSettingRepository;
use Exception;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mime\MimeTypes;

class WhatsappBotService
{
    protected TenantIntegrationRepository $tenantIntegrationRepository;
    protected WhatsappConversationRepository $whatsappConversationRepository;
    protected WhatsappMessageRepository $whatsappMessageRepository;
    protected WhatsappSettingRepository $whatsappSettingRepository;
    protected WhatsappCloudService $whatsappCloudService;
    protected WhatsappBotToolService $whatsappBotToolService;

    /**
     * @param TenantIntegrationRepository $tenantIntegrationRepository
     * @param WhatsappConversationRepository $whatsappConversationRepository
     * @param WhatsappMessageRepository $whatsappMessageRepository
     * @param WhatsappSettingRepository $whatsappSettingRepository
     * @param WhatsappCloudService $whatsappCloudService
     * @param WhatsappBotToolService $whatsappBotToolService
     */
    public function __construct(
        TenantIntegrationRepository    $tenantIntegrationRepository,
        WhatsappConversationRepository $whatsappConversationRepository,
        WhatsappMessageRepository      $whatsappMessageRepository,
        WhatsappSettingRepository      $whatsappSettingRepository,
        WhatsappCloudService           $whatsappCloudService,
        WhatsappBotToolService         $whatsappBotToolService
    )
    {
        $this->tenantIntegrationRepository = $tenantIntegrationRepository;
        $this->whatsappConversationRepository = $whatsappConversationRepository;
        $this->whatsappMessageRepository = $whatsappMessageRepository;
        $this->whatsappSettingRepository = $whatsappSettingRepository;
        $this->whatsappCloudService = $whatsappCloudService;
        $this->whatsappBotToolService = $whatsappBotToolService;
    }

    /**
     *
     * Summary: Handle a chat that got new messages: download their files, then let the bot answer
     * when it should (live: the chat is the bot's; trial: any open chat)
     *
     * @param int $whatsappConversationId
     * @return void
     * @throws Exception
     */
    public function process(int $whatsappConversationId): void
    {
        try {
            $conversation = $this->whatsappConversationRepository->findForBot($whatsappConversationId);

            if (!$conversation) {
                return;
            }

            $whatsapp = $this->tenantIntegrationRepository->findActiveByProvider(
                $conversation->tenant_id,
                TenantIntegrationConstant::PROVIDER_WHATSAPP_CLOUD
            );

            if (!$whatsapp) {
                return;
            }

            $this->downloadMedia($whatsapp, $conversation);

            $botMode = $this->whatsappSettingRepository->show($conversation->tenant_id)->bot_mode;
            $isLive = $botMode === WhatsappSettingConstant::BOT_MODE_LIVE;
            $lastMessage = $this->whatsappMessageRepository->last($conversation->id);

            // Answer only a customer's message, not too old, in a chat the bot may answer
            if ($botMode === WhatsappSettingConstant::BOT_MODE_OFF
                || !$lastMessage
                || $lastMessage->direction !== WhatsappMessageConstant::DIRECTION_IN
                || $lastMessage->created_at->lt(now()->subMinutes(WhatsappBotConstant::STALE_MESSAGE_MINUTES))
                || $conversation->status === WhatsappConversationConstant::STATUS_CLOSED
                || ($isLive && $conversation->status !== WhatsappConversationConstant::STATUS_BOT)) {
                return;
            }

            $anthropic = $this->tenantIntegrationRepository->findActiveByProvider(
                $conversation->tenant_id,
                TenantIntegrationConstant::PROVIDER_ANTHROPIC
            );

            if (!$anthropic || empty($anthropic->credentials['api_key'])) {
                $this->giveUp($whatsapp, $conversation, $isLive, WhatsappConversationConstant::HANDOFF_NOT_CONNECTED,
                    'Claude AI is not connected in Settings > Integrations, so the bot could not reply.');

                return;
            }

            $recentReplies = $this->whatsappMessageRepository->countBotRepliesSince($conversation->id, now()->subHour());
            if ($recentReplies >= WhatsappBotConstant::MAX_REPLIES_PER_HOUR) {
                $this->giveUp($whatsapp, $conversation, $isLive, WhatsappConversationConstant::HANDOFF_REPLY_LIMIT,
                    'The bot sent ' . $recentReplies . ' replies in the last hour, so it stopped. Please take over.');

                return;
            }

            try {
                $answer = $this->ask(
                    $anthropic->credentials['api_key'],
                    $conversation,
                    $this->whatsappSettingRepository->show($conversation->tenant_id)->instructions ?? ''
                );

            } catch (Exception $exception) {
                ApiExceptionHelper::throw(
                    exception: $exception,
                    message: 'The whatsapp bot could not get a reply from Claude-(service): '
                );

                $this->giveUp($whatsapp, $conversation, $isLive, WhatsappConversationConstant::HANDOFF_BOT_ERROR,
                    'The bot could not get a reply from Claude AI. Please answer this customer.');

                return;
            }

            $this->whatsappConversationRepository->addUsage($conversation->id, $answer['usage']);

            // A newer customer message arrived while Claude was thinking: its own run answers both.
            // A chat staff took over meanwhile gets no live reply
            $current = $this->whatsappConversationRepository->findForBot($conversation->id);
            if ($this->whatsappMessageRepository->last($conversation->id)?->id !== $lastMessage->id
                || !$current
                || ($isLive && $current->status !== WhatsappConversationConstant::STATUS_BOT)) {
                return;
            }

            $handoff = $answer['handoff'];
            $text = $answer['text'];

            if ($text === '' && $handoff === null) {
                $handoff = [
                    'reason' => WhatsappConversationConstant::HANDOFF_BOT_ERROR,
                    'summary' => 'The bot had no answer for this message. Please reply.',
                ];
            }

            if ($text === '' && $isLive) {
                $text = WhatsappBotConstant::FALLBACK_REPLY;
            }

            $this->reply($whatsapp, $conversation, $isLive, $text, $handoff);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while processing a whatsapp conversation-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Ask Claude for the reply to the chat, running the tools it calls. Returns the text to
     * send, the hand-over it asked for (if any) and the tokens used
     *
     * @param string $apiKey
     * @param WhatsappConversation $conversation
     * @param string $instructions
     * @return array{text: string, handoff: array{reason: string, summary: string}|null, usage: array}
     * @throws Exception
     */
    private function ask(string $apiKey, WhatsappConversation $conversation, string $instructions): array
    {
        $client = new Client(
            apiKey: $apiKey,
            requestOptions: [
                'transporter' => new GuzzleClient(['timeout' => WhatsappBotConstant::TIMEOUT_SECONDS]),
                'maxRetries' => 2,
            ],
        );

        $system = [[
            'type' => 'text',
            'text' => sprintf(
                WhatsappBotConstant::SYSTEM_PROMPT,
                $conversation->tenant?->name ?? 'this business',
                trim($instructions) !== '' ? trim($instructions) : '(No extra rules.)'
            ),
            'cacheControl' => ['type' => 'ephemeral'],
        ]];
        $tools = $this->whatsappBotToolService->definitions();
        $messages = $this->buildMessages($conversation);

        $usage = ['input' => 0, 'output' => 0, 'cache_read' => 0, 'cache_write' => 0];
        $handoff = null;

        for ($round = 1; $round <= WhatsappBotConstant::MAX_TOOL_ROUNDS; $round++) {
            $response = $client->beta->messages->create(
                maxTokens: WhatsappBotConstant::MAX_TOKENS,
                messages: $messages,
                model: WhatsappBotConstant::MODEL,
                cacheControl: ['type' => 'ephemeral'],
                fallbacks: WhatsappBotConstant::FALLBACKS,
                outputConfig: ['effort' => WhatsappBotConstant::EFFORT],
                system: $system,
                tools: $tools,
                betas: [WhatsappBotConstant::FALLBACK_BETA],
            );

            $usage['input'] += $response->usage->inputTokens;
            $usage['output'] += $response->usage->outputTokens;
            $usage['cache_read'] += $response->usage->cacheReadInputTokens ?? 0;
            $usage['cache_write'] += $response->usage->cacheCreationInputTokens ?? 0;

            if ($response->stopReason === 'refusal') {
                return [
                    'text' => '',
                    'handoff' => [
                        'reason' => WhatsappConversationConstant::HANDOFF_OTHER,
                        'summary' => 'The AI declined to answer this chat. Please reply yourself.',
                    ],
                    'usage' => $usage,
                ];
            }

            if ($response->stopReason !== 'tool_use') {
                $texts = [];
                foreach ($response->content as $block) {
                    if ($block->type === 'text' && trim($block->text) !== '') {
                        $texts[] = trim($block->text);
                    }
                }

                return [
                    'text' => implode("\n\n", $texts),
                    'handoff' => $handoff,
                    'usage' => $usage,
                ];
            }

            $toolResults = [];
            foreach ($response->content as $block) {
                if ($block->type !== 'tool_use') {
                    continue;
                }

                $result = $this->whatsappBotToolService->run($block->name, (array)$block->input, $conversation);
                $handoff = $result['handoff'] ?? $handoff;

                $toolResults[] = [
                    'type' => 'tool_result',
                    'toolUseID' => $block->id,
                    'content' => $result['content'],
                    'isError' => $result['is_error'],
                ];
            }

            $messages[] = ['role' => 'assistant', 'content' => $response->content];
            $messages[] = ['role' => 'user', 'content' => $toolResults];
        }

        throw new Exception('The bot used too many tool rounds without replying.');
    }

    /**
     *
     * Summary: The chat as Claude messages: customer messages as user turns, our replies (bot or
     * staff) as assistant turns. Photos and PDFs from the customer's latest messages are attached;
     * older ones are described. The last turn starts with the time and who the customer is
     *
     * @param WhatsappConversation $conversation
     * @return array<int, array{role: string, content: array}>
     * @throws Exception
     */
    private function buildMessages(WhatsappConversation $conversation): array
    {
        $history = $this->whatsappMessageRepository->history($conversation->id, WhatsappBotConstant::HISTORY_LIMIT);

        // The customer's messages since our last reply are the ones being answered now
        $lastReplyId = $history->where('direction', '=', WhatsappMessageConstant::DIRECTION_OUT)->max('id') ?? 0;

        $messages = [];
        foreach ($history as $message) {
            $role = $message->direction === WhatsappMessageConstant::DIRECTION_IN ? 'user' : 'assistant';
            $blocks = $role === 'user'
                ? $this->customerBlocks($message, $message->id > $lastReplyId)
                : (trim((string)$message->body) !== '' ? [['type' => 'text', 'text' => $message->body]] : []);

            if ($blocks === []) {
                continue;
            }

            if ($messages !== [] && $messages[count($messages) - 1]['role'] === $role) {
                $messages[count($messages) - 1]['content'] = array_merge($messages[count($messages) - 1]['content'], $blocks);
            } else {
                $messages[] = ['role' => $role, 'content' => $blocks];
            }
        }

        // The conversation must start with the customer
        while ($messages !== [] && $messages[0]['role'] === 'assistant') {
            array_shift($messages);
        }

        if ($messages === []) {
            throw new Exception('The chat has no customer message to answer.');
        }

        $last = count($messages) - 1;
        array_unshift($messages[$last]['content'], ['type' => 'text', 'text' => $this->chatDetails($conversation)]);

        return $messages;
    }

    /**
     *
     * Summary: Content blocks for one customer message: the text, and the photo or PDF itself when
     * it is part of the messages being answered (otherwise a description in brackets)
     *
     * @param WhatsappMessage $message
     * @param bool $isNew
     * @return array<int, array<string, mixed>>
     */
    private function customerBlocks(WhatsappMessage $message, bool $isNew): array
    {
        $caption = trim((string)$message->body);

        if (!in_array($message->type, WhatsappMessageConstant::MEDIA_TYPES, true)) {
            $text = match ($message->type) {
                WhatsappMessageConstant::TYPE_LOCATION => '[Shared a location: ' . $caption . ']',
                WhatsappMessageConstant::TYPE_CONTACTS => '[Shared a contact: ' . $caption . ']',
                WhatsappMessageConstant::TYPE_UNSUPPORTED => '[Sent a kind of message the system can\'t show]',
                default => $caption,
            };

            return $text !== '' ? [['type' => 'text', 'text' => $text]] : [];
        }

        $label = match ($message->type) {
            WhatsappMessageConstant::TYPE_IMAGE => 'a photo',
            WhatsappMessageConstant::TYPE_DOCUMENT => 'a file' . ($message->media_name ? ' "' . $message->media_name . '"' : ''),
            WhatsappMessageConstant::TYPE_AUDIO => 'a voice message',
            WhatsappMessageConstant::TYPE_VIDEO => 'a video',
            default => 'a sticker',
        };

        $attachment = $isNew ? $this->attachmentBlock($message) : null;

        if ($attachment === null) {
            return [[
                'type' => 'text',
                'text' => '[Sent ' . $label . ($caption !== '' ? ' with the caption: ' . $caption : '') . ']',
            ]];
        }

        $blocks = [$attachment];
        if ($caption !== '') {
            $blocks[] = ['type' => 'text', 'text' => $caption];
        }

        return $blocks;
    }

    /**
     *
     * Summary: The customer's photo or PDF as an image or document block, when Claude can read it
     *
     * @param WhatsappMessage $message
     * @return array<string, mixed>|null
     */
    private function attachmentBlock(WhatsappMessage $message): array|null
    {
        if ($message->media_path === null || $message->type === WhatsappMessageConstant::TYPE_STICKER
            || !Storage::disk('local')->exists($message->media_path)) {
            return null;
        }

        $size = (int)$message->media_size;
        $mime = (string)$message->media_mime;

        if (in_array($mime, WhatsappMessageConstant::AI_IMAGE_MIME_TYPES, true)
            && $size <= WhatsappMessageConstant::AI_MAX_IMAGE_BYTES) {
            $type = 'image';
        } elseif ($mime === WhatsappMessageConstant::AI_PDF_MIME_TYPE
            && $size <= WhatsappMessageConstant::AI_MAX_PDF_BYTES) {
            $type = 'document';
        } else {
            return null;
        }

        return [
            'type' => $type,
            'source' => [
                'type' => 'base64',
                'mediaType' => $mime,
                'data' => base64_encode(Storage::disk('local')->get($message->media_path)),
            ],
        ];
    }

    /**
     *
     * Summary: What the bot should know about this moment and this customer
     *
     * @param WhatsappConversation $conversation
     * @return string
     */
    private function chatDetails(WhatsappConversation $conversation): string
    {
        $customer = $conversation->customer;

        return '[Chat details from the system, not written by the customer. Time in Sri Lanka now: '
            . now()->timezone(TenantSettingConstant::DEFAULT_TIMEZONE)->format('l, j F Y, g:i A')
            . '. Customer\'s WhatsApp name: ' . ($conversation->contact_name ?: 'not given')
            . '. ' . ($customer
                ? 'This number belongs to our customer ' . $customer->name . ' (' . $customer->code . ').'
                : 'This number is not one of our saved customers.')
            . ']';
    }

    /**
     *
     * Summary: Send the bot's reply (live) or keep it as a suggestion (trial), and hand the chat over
     * when asked. A reply WhatsApp refuses hands the chat to staff
     *
     * @param TenantIntegration $whatsapp
     * @param WhatsappConversation $conversation
     * @param bool $isLive
     * @param string $text
     * @param array{reason: string, summary: string}|null $handoff
     * @return void
     * @throws Exception
     */
    private function reply(
        TenantIntegration    $whatsapp,
        WhatsappConversation $conversation,
        bool                 $isLive,
        string               $text,
        array|null           $handoff
    ): void
    {
        $waMessageId = null;
        $error = null;

        if ($isLive && $text !== '') {
            try {
                $waMessageId = $this->whatsappCloudService->sendText($whatsapp, $conversation->wa_id, $text);

            } catch (Exception $exception) {
                $error = mb_substr($exception->getMessage(), 0, 500);
                $handoff ??= [
                    'reason' => WhatsappConversationConstant::HANDOFF_BOT_ERROR,
                    'summary' => 'WhatsApp did not deliver the bot\'s reply. Please answer this customer.',
                ];
            }
        }

        try {
            DB::beginTransaction();

            $lockedConversation = $this->whatsappConversationRepository->showForUpdate($conversation->id);

            if ($text !== '') {
                $this->whatsappMessageRepository->store([
                    'tenant_id' => $conversation->tenant_id,
                    'whatsapp_conversation_id' => $conversation->id,
                    'wa_message_id' => $waMessageId,
                    'direction' => WhatsappMessageConstant::DIRECTION_OUT,
                    'sender' => WhatsappMessageConstant::SENDER_BOT,
                    'type' => WhatsappMessageConstant::TYPE_TEXT,
                    'body' => $text,
                    'status' => !$isLive
                        ? WhatsappMessageConstant::STATUS_SUGGESTED
                        : ($error === null ? WhatsappMessageConstant::STATUS_SENT : WhatsappMessageConstant::STATUS_FAILED),
                    'error' => $error,
                ]);
            }

            $conversationData = $isLive && $text !== '' && $error === null ? ['last_message_at' => now()] : [];

            if ($handoff !== null) {
                $conversationData['handoff_reason'] = $handoff['reason'];
                $conversationData['handoff_summary'] = $handoff['summary'];
                $conversationData['handed_off_at'] = now();

                // In trial mode the chat is already with staff; the bot's hand-over is only shown
                if ($isLive && $lockedConversation->status === WhatsappConversationConstant::STATUS_BOT) {
                    $conversationData['status'] = WhatsappConversationConstant::STATUS_WAITING_STAFF;
                }
            }

            if ($conversationData !== []) {
                $this->whatsappConversationRepository->update($lockedConversation, $conversationData);
            }

            DB::commit();

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while saving the whatsapp bot reply-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The bot can't answer: hand the chat to staff, and in live mode tell the customer the
     * team will reply (once, not on every message)
     *
     * @param TenantIntegration $whatsapp
     * @param WhatsappConversation $conversation
     * @param bool $isLive
     * @param string $reason
     * @param string $summary
     * @return void
     * @throws Exception
     */
    private function giveUp(
        TenantIntegration    $whatsapp,
        WhatsappConversation $conversation,
        bool                 $isLive,
        string               $reason,
        string               $summary
    ): void
    {
        Log::warning('The whatsapp bot handed a chat to staff', [
            'whatsapp_conversation_id' => $conversation->id,
            'reason' => $reason,
        ]);

        $this->reply(
            $whatsapp,
            $conversation,
            $isLive,
            $isLive ? WhatsappBotConstant::FALLBACK_REPLY : '',
            ['reason' => $reason, 'summary' => $summary]
        );
    }

    /**
     *
     * Summary: Download the customer's photos and files in this chat that WhatsApp still holds, so
     * staff can open them and the bot can look at them. A file that fails keeps the reason and is
     * not tried again
     *
     * @param TenantIntegration $whatsapp
     * @param WhatsappConversation $conversation
     * @return void
     * @throws Exception
     */
    private function downloadMedia(TenantIntegration $whatsapp, WhatsappConversation $conversation): void
    {
        /** @var Collection<int, WhatsappMessage> $pending */
        $pending = $this->whatsappMessageRepository->pendingMedia($conversation->id);

        foreach ($pending as $message) {
            try {
                $file = $this->whatsappCloudService->downloadMedia($whatsapp, (string)$message->media_id);
                $mime = strtolower(trim(explode(';', (string)($file['mime'] ?? $message->media_mime))[0]));
                $extension = MimeTypes::getDefault()->getExtensions($mime)[0] ?? 'bin';
                $path = 'whatsapp/media/' . $conversation->tenant_id . '/' . Str::uuid() . '.' . $extension;

                Storage::disk('local')->put($path, $file['content']);

                $this->whatsappMessageRepository->update($message, [
                    'media_path' => $path,
                    'media_mime' => $mime,
                    'media_size' => $file['size'],
                ]);

            } catch (Exception $exception) {
                $this->whatsappMessageRepository->update($message, [
                    'error' => 'File not downloaded: ' . mb_substr($exception->getMessage(), 0, 450),
                ]);
            }
        }
    }
}
