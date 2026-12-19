<?php

namespace App\Services\Whatsapp;

use App\Constants\WhatsappMessageConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\TenantIntegration;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class WhatsappCloudService
{
    /**
     *
     * Summary: Send a text message to a WhatsApp number from the tenant's business number, and
     * return WhatsApp's ID for it. A failure is a 422 with WhatsApp's reason
     *
     * @param TenantIntegration $integration
     * @param string $waId
     * @param string $body
     * @return string
     * @throws Exception
     */
    public function sendText(TenantIntegration $integration, string $waId, string $body): string
    {
        try {
            $response = $this->client($integration)->post(
                $this->graphUrl(($integration->settings['phone_number_id'] ?? '') . '/messages'),
                [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $waId,
                    'type' => 'text',
                    'text' => [
                        'preview_url' => false,
                        'body' => mb_substr($body, 0, WhatsappMessageConstant::MAX_BODY_LENGTH),
                    ],
                ]
            );

            $messageId = $response->json('messages.0.id');

            if (!$response->successful() || !is_string($messageId)) {
                throw new Exception('WhatsApp did not send the message: ' . $this->errorText($response), 422);
            }

            return $messageId;

        } catch (ConnectionException $exception) {
            throw new Exception('Could not reach WhatsApp. Try again.', 422, $exception);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while sending a whatsapp message-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Download a photo or file a customer sent, by WhatsApp's media ID
     *
     * @param TenantIntegration $integration
     * @param string $mediaId
     * @return array{content: string, mime: string|null, size: int}
     * @throws Exception
     */
    public function downloadMedia(TenantIntegration $integration, string $mediaId): array
    {
        try {
            $info = $this->client($integration)->get($this->graphUrl($mediaId));
            $url = $info->json('url');

            if (!$info->successful() || !is_string($url)) {
                throw new Exception('WhatsApp did not give the file: ' . $this->errorText($info), 422);
            }

            if ((int)$info->json('file_size', 0) > WhatsappMessageConstant::MAX_MEDIA_BYTES) {
                throw new Exception('The file is too large to download.', 422);
            }

            $file = $this->client($integration)->get($url);

            if (!$file->successful()) {
                throw new Exception('WhatsApp did not give the file: HTTP ' . $file->status(), 422);
            }

            $content = $file->body();

            return [
                'content' => $content,
                'mime' => $info->json('mime_type'),
                'size' => strlen($content),
            ];

        } catch (ConnectionException $exception) {
            throw new Exception('Could not reach WhatsApp to download the file.', 422, $exception);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while downloading whatsapp media-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Check that a webhook request came from Meta: its X-Hub-Signature-256 header must be
     * the HMAC-SHA256 of the raw body with the app secret
     *
     * @param string $rawBody
     * @param string|null $signatureHeader
     * @param string $appSecret
     * @return bool
     */
    public function hasValidSignature(string $rawBody, string|null $signatureHeader, string $appSecret): bool
    {
        if ($signatureHeader === null || $appSecret === '' || !str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $appSecret), substr($signatureHeader, 7));
    }

    /**
     *
     * Summary: An HTTP client signed in with the tenant's access token
     *
     * @param TenantIntegration $integration
     * @return PendingRequest
     */
    private function client(TenantIntegration $integration): PendingRequest
    {
        return Http::withToken($integration->credentials['access_token'] ?? '')
            ->acceptJson()
            ->timeout(config('services.whatsapp.timeout'));
    }

    /**
     *
     * Summary: A Graph API URL
     *
     * @param string $path
     * @return string
     */
    private function graphUrl(string $path): string
    {
        return rtrim(config('services.whatsapp.graph_url'), '/') . '/'
            . config('services.whatsapp.graph_version') . '/' . ltrim($path, '/');
    }

    /**
     *
     * Summary: WhatsApp's reason for a failed request
     *
     * @param Response $response
     * @return string
     */
    private function errorText(Response $response): string
    {
        $error = $response->json('error');

        if (!is_array($error)) {
            return 'HTTP ' . $response->status();
        }

        return trim(($error['error_user_msg'] ?? $error['message'] ?? 'Unknown error')
            . (isset($error['code']) ? ' (code ' . $error['code'] . ')' : ''));
    }
}
