<?php

namespace App\Http\Controllers\V1\WhatsappWebhook;

use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Services\Whatsapp\WhatsappWebhookService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsappWebhookController extends Controller
{
    protected WhatsappWebhookService $whatsappWebhookService;

    /**
     * @param WhatsappWebhookService $whatsappWebhookService
     */
    public function __construct(WhatsappWebhookService $whatsappWebhookService)
    {
        $this->whatsappWebhookService = $whatsappWebhookService;
    }

    /**
     *
     * Summary: Answer Meta's verification request with its challenge when the verify token matches
     *
     * @param Request $request
     * @return Response
     */
    public function verify(Request $request): Response
    {
        try {
            // PHP turns the dots in hub.mode, hub.verify_token and hub.challenge into underscores
            $challenge = $this->whatsappWebhookService->verify(
                $request->query('hub_mode'),
                $request->query('hub_verify_token'),
                $request->query('hub_challenge')
            );

            return response($challenge, 200)->header('Content-Type', 'text/plain');

        } catch (Exception $exception) {
            return response('Forbidden', 403)->header('Content-Type', 'text/plain');
        }
    }

    /**
     *
     * Summary: Take in messages and delivery updates from Meta. Answers 200 quickly (the bot replies
     * from the queue); a bad signature is a 403, and any other failure a 500 so Meta sends it again
     *
     * @param Request $request
     * @return Response
     */
    public function handle(Request $request): Response
    {
        try {
            $this->whatsappWebhookService->handle(
                $request->getContent(),
                $request->header('X-Hub-Signature-256')
            );

            return response('OK', 200)->header('Content-Type', 'text/plain');

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while handling the whatsapp webhook-(controller): '
            );

            return $exception->getCode() === 403
                ? response('Forbidden', 403)->header('Content-Type', 'text/plain')
                : response('Error', 500)->header('Content-Type', 'text/plain');
        }
    }
}
