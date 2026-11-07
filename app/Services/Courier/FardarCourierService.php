<?php

namespace App\Services\Courier;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class FardarCourierService
{
    /**
     *
     * Summary: Book a parcel with Fardar Express and return its waybill number. Fardar answers
     * with a JSON body whose status is 200 on success, with the waybill in waybill_no. A failed
     * booking is raised as a validation error on "courier" so the user sees why.
     *
     * The client ID and API key are never logged; only the order code and Fardar's reply status.
     *
     * @param array $credentials client_id and api_key from the tenant's FARDAR integration
     * @param array $parcelData order_id, parcel_weight, parcel_description, recipient_name,
     * recipient_contact_1, recipient_contact_2, recipient_address, recipient_city, amount, exchange
     * @return string
     * @throws ValidationException
     */
    public function book(array $credentials, array $parcelData): string
    {
        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(config('services.fardar.timeout'))
                ->post(config('services.fardar.order_url'), array_merge($parcelData, [
                    'client_id' => $credentials['client_id'],
                    'api_key' => $credentials['api_key'],
                ]));

        } catch (ConnectionException $exception) {
            Log::error('Fardar booking could not connect', [
                'order_id' => $parcelData['order_id'],
                'error' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'courier' => 'Couldn\'t reach Fardar Express. Check the connection and try again.',
            ]);
        }

        $body = $response->json();
        $status = is_array($body) ? (int)($body['status'] ?? 0) : 0;
        $waybill = is_array($body) ? trim((string)($body['waybill_no'] ?? '')) : '';

        if (!$response->successful() || $status !== 200 || $waybill === '') {
            Log::error('Fardar booking was not accepted', [
                'order_id' => $parcelData['order_id'],
                'http_status' => $response->status(),
                'fardar_status' => is_array($body) ? ($body['status'] ?? null) : null,
                'fardar_message' => is_array($body) ? ($body['message'] ?? $body['error'] ?? null) : null,
            ]);

            $reason = is_array($body) ? ($body['message'] ?? $body['error'] ?? null) : null;

            throw ValidationException::withMessages([
                'courier' => 'Fardar Express didn\'t accept the parcel'
                    . (is_string($reason) && $reason !== '' ? ': ' . $reason : '.')
                    . ' Check the integration keys and the order\'s delivery details.',
            ]);
        }

        Log::info('Fardar booking accepted', [
            'order_id' => $parcelData['order_id'],
            'waybill_no' => $waybill,
        ]);

        return $waybill;
    }
}
