<?php

namespace App\Repositories\WhatsappMessage;

use App\Constants\WhatsappMessageConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\WhatsappMessage;
use Carbon\CarbonInterface;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class WhatsappMessageRepository
{
    /**
     *
     * Summary: Retrieve the latest messages of a chat, oldest first
     *
     * @param int $whatsappConversationId
     * @param int $limit
     * @return \Illuminate\Support\Collection
     * @throws Exception
     */
    public function latest(int $whatsappConversationId, int $limit): \Illuminate\Support\Collection
    {
        try {
            return WhatsappMessage::with([
                'sentBy:id,name',
            ])->where('whatsapp_conversation_id', '=', $whatsappConversationId)
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
                ->reverse()
                ->values();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching whatsapp messages-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the latest messages of a chat that the customer saw or sent (no unsent
     * suggestions or failed replies), oldest first, for the bot to read
     *
     * @param int $whatsappConversationId
     * @param int $limit
     * @return Collection
     * @throws Exception
     */
    public function history(int $whatsappConversationId, int $limit): Collection
    {
        try {
            return WhatsappMessage::where('whatsapp_conversation_id', '=', $whatsappConversationId)
                ->whereNotIn('status', [
                    WhatsappMessageConstant::STATUS_SUGGESTED,
                    WhatsappMessageConstant::STATUS_FAILED,
                ])
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
                ->reverse()
                ->values();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching whatsapp message history-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the last message of a chat that the customer saw or sent
     *
     * @param int $whatsappConversationId
     * @return WhatsappMessage|null
     * @throws Exception
     */
    public function last(int $whatsappConversationId): WhatsappMessage|null
    {
        try {
            return WhatsappMessage::where('whatsapp_conversation_id', '=', $whatsappConversationId)
                ->whereNotIn('status', [
                    WhatsappMessageConstant::STATUS_SUGGESTED,
                    WhatsappMessageConstant::STATUS_FAILED,
                ])
                ->orderByDesc('id')
                ->first();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching the last whatsapp message-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a message of a tenant's chat by ID
     *
     * @param int $tenantId
     * @param int $whatsappConversationId
     * @param int $whatsappMessageId
     * @return WhatsappMessage
     * @throws Exception
     */
    public function show(int $tenantId, int $whatsappConversationId, int $whatsappMessageId): WhatsappMessage
    {
        try {
            return WhatsappMessage::where('tenant_id', '=', $tenantId)
                ->where('whatsapp_conversation_id', '=', $whatsappConversationId)
                ->findOrFail($whatsappMessageId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp message-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a message by WhatsApp's own message ID, if we have it
     *
     * @param string $waMessageId
     * @return WhatsappMessage|null
     * @throws Exception
     */
    public function findByWaMessageId(string $waMessageId): WhatsappMessage|null
    {
        try {
            return WhatsappMessage::where('wa_message_id', '=', $waMessageId)->first();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp message-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the customer's photos and files in a chat that are not downloaded yet
     *
     * @param int $whatsappConversationId
     * @return Collection
     * @throws Exception
     */
    public function pendingMedia(int $whatsappConversationId): Collection
    {
        try {
            return WhatsappMessage::where('whatsapp_conversation_id', '=', $whatsappConversationId)
                ->where('direction', '=', WhatsappMessageConstant::DIRECTION_IN)
                ->whereNotNull('media_id')
                ->whereNull('media_path')
                ->whereNull('error')
                ->orderBy('id')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching pending whatsapp media-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Count the replies the bot sent in a chat since a moment
     *
     * @param int $whatsappConversationId
     * @param CarbonInterface $since
     * @return int
     * @throws Exception
     */
    public function countBotRepliesSince(int $whatsappConversationId, CarbonInterface $since): int
    {
        try {
            return WhatsappMessage::where('whatsapp_conversation_id', '=', $whatsappConversationId)
                ->where('sender', '=', WhatsappMessageConstant::SENDER_BOT)
                ->where('created_at', '>=', $since)
                ->count();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting whatsapp bot replies-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new message
     *
     * @param array $whatsappMessageData
     * @return WhatsappMessage
     * @throws Exception
     */
    public function store(array $whatsappMessageData): WhatsappMessage
    {
        try {
            $whatsappMessage = new WhatsappMessage();
            $whatsappMessage->tenant_id = $whatsappMessageData['tenant_id'];
            $whatsappMessage->whatsapp_conversation_id = $whatsappMessageData['whatsapp_conversation_id'];
            $whatsappMessage->wa_message_id = $whatsappMessageData['wa_message_id'] ?? null;
            $whatsappMessage->direction = $whatsappMessageData['direction'];
            $whatsappMessage->sender = $whatsappMessageData['sender'];
            $whatsappMessage->sent_by = $whatsappMessageData['sent_by'] ?? null;
            $whatsappMessage->type = $whatsappMessageData['type'];
            $whatsappMessage->body = $whatsappMessageData['body'] ?? null;
            $whatsappMessage->media_id = $whatsappMessageData['media_id'] ?? null;
            $whatsappMessage->media_mime = $whatsappMessageData['media_mime'] ?? null;
            $whatsappMessage->media_name = $whatsappMessageData['media_name'] ?? null;
            $whatsappMessage->status = $whatsappMessageData['status'];
            $whatsappMessage->error = $whatsappMessageData['error'] ?? null;
            if (isset($whatsappMessageData['created_at'])) $whatsappMessage->created_at =
                $whatsappMessageData['created_at'];
            $whatsappMessage->save();

            return $whatsappMessage;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a whatsapp message-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the message (delivery status, downloaded file)
     *
     * @param WhatsappMessage $whatsappMessage
     * @param array $whatsappMessageData
     * @return WhatsappMessage
     * @throws Exception
     */
    public function update(WhatsappMessage $whatsappMessage, array $whatsappMessageData): WhatsappMessage
    {
        try {
            if (isset($whatsappMessageData['wa_message_id'])) $whatsappMessage->wa_message_id =
                $whatsappMessageData['wa_message_id'];
            if (isset($whatsappMessageData['status'])) $whatsappMessage->status = $whatsappMessageData['status'];
            if (array_key_exists('error', $whatsappMessageData)) $whatsappMessage->error = $whatsappMessageData['error'];
            if (isset($whatsappMessageData['media_path'])) $whatsappMessage->media_path =
                $whatsappMessageData['media_path'];
            if (isset($whatsappMessageData['media_mime'])) $whatsappMessage->media_mime =
                $whatsappMessageData['media_mime'];
            if (isset($whatsappMessageData['media_size'])) $whatsappMessage->media_size =
                $whatsappMessageData['media_size'];
            $whatsappMessage->save();

            return $whatsappMessage;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the whatsapp message-(repository): '
            );

            throw $exception;
        }
    }
}
