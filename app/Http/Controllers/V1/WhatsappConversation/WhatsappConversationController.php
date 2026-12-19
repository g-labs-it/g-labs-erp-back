<?php

namespace App\Http\Controllers\V1\WhatsappConversation;

use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\WhatsappConversation\StoreWhatsappMessageRequest;
use App\Http\Requests\WhatsappConversation\UpdateWhatsappConversationStatusRequest;
use App\Services\WhatsappConversation\WhatsappConversationService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Throwable;

class WhatsappConversationController extends Controller implements HasMiddleware
{
    protected WhatsappConversationService $whatsappConversationService;

    /**
     * @param WhatsappConversationService $whatsappConversationService
     */
    public function __construct(WhatsappConversationService $whatsappConversationService)
    {
        $this->whatsappConversationService = $whatsappConversationService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view whatsapp conversation', only: ['index', 'summary', 'show', 'media']),
            new Middleware('permission:reply whatsapp conversation', only: ['updateStatus', 'reply']),
        ];
    }

    /**
     *
     * Summary: Retrieve all Whatsapp chats
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'status', 'unread']);
            $perPage = $request->input('per_page') ?? null;

            $whatsappConversations = $this->whatsappConversationService->index($search, $perPage);

            return $this->successResponse(
                data: $whatsappConversations,
                message: 'Whatsapp conversations retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching whatsapp conversations-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific Whatsapp chat
     *
     * @param int $whatsappConversationId
     * @return JsonResponse
     */
    public function show(int $whatsappConversationId): JsonResponse
    {
        try {
            $whatsappConversation = $this->whatsappConversationService->show($whatsappConversationId);

            return $this->successResponse(
                data: $whatsappConversation,
                message: 'Whatsapp conversation retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp conversation-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Count the chats by status, and those with unread messages
     *
     * @return JsonResponse
     */
    public function summary(): JsonResponse
    {
        try {
            $summary = $this->whatsappConversationService->summary();

            return $this->successResponse(
                data: $summary,
                message: 'Whatsapp conversation summary retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting whatsapp conversations-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Take a chat over, give it back to the bot, or close it
     *
     * @param UpdateWhatsappConversationStatusRequest $request
     * @param int $whatsappConversationId
     * @return JsonResponse
     * @throws Throwable
     */
    public function updateStatus(
        UpdateWhatsappConversationStatusRequest $request,
        int                                     $whatsappConversationId
    ): JsonResponse
    {
        try {
            Log::info('Status update request received for whatsapp conversation', [
                'whatsapp_conversation_id' => $whatsappConversationId,
                'request_data' => $request->validated(),
            ]);

            $whatsappConversation = $this->whatsappConversationService->updateStatus(
                $whatsappConversationId,
                $request->validated()
            );

            return $this->successResponse(
                data: $whatsappConversation,
                message: 'Whatsapp conversation status updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the whatsapp conversation status-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Send a staff reply to the customer
     *
     * @param StoreWhatsappMessageRequest $request
     * @param int $whatsappConversationId
     * @return JsonResponse
     * @throws Throwable
     */
    public function reply(StoreWhatsappMessageRequest $request, int $whatsappConversationId): JsonResponse
    {
        try {
            Log::info('Reply request received for whatsapp conversation', [
                'whatsapp_conversation_id' => $whatsappConversationId,
            ]);

            $whatsappMessage = $this->whatsappConversationService->reply(
                $whatsappConversationId,
                $request->validated()
            );

            return $this->successResponse(
                data: $whatsappMessage,
                message: 'Whatsapp reply sent successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while sending a whatsapp reply-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Open a photo or file the customer sent (inline when the browser can show it safely)
     *
     * @param Request $request
     * @param int $whatsappConversationId
     * @param int $whatsappMessageId
     * @return BinaryFileResponse|JsonResponse
     */
    public function media(
        Request $request,
        int     $whatsappConversationId,
        int     $whatsappMessageId
    ): BinaryFileResponse|JsonResponse
    {
        try {
            $file = $this->whatsappConversationService->media($whatsappConversationId, $whatsappMessageId);

            $inline = $file['viewable'] && !$request->boolean('download');

            $disposition = HeaderUtils::makeDisposition(
                $inline ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT,
                $file['name'],
                Str::ascii($file['name']) ?: 'file'
            );

            return response()->file($file['path'], [
                'Content-Type' => $file['viewable'] ? $file['mime_type'] : 'application/octet-stream',
                'Content-Disposition' => $disposition,
                'X-Content-Type-Options' => 'nosniff',
            ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp file-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
