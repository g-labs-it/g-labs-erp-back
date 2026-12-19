<?php

namespace App\Repositories\WhatsappConversation;

use App\Helpers\ApiExceptionHelper;
use App\Helpers\PhoneNumberHelper;
use App\Models\WhatsappConversation;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class WhatsappConversationRepository
{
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
            $query = WhatsappConversation::with([
                'customer:id,code,name',
                'assignedTo:id,name',
                'latestMessage',
            ])->orderByDesc('last_message_at')->orderByDesc('id');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'tenant_id':
                            $query->where('tenant_id', '=', $filterValue);
                            break;

                        case 'status':
                            $query->where('status', '=', $filterValue);
                            break;

                        case 'unread':
                            if ((int)$filterValue === 1) {
                                $query->where('unread_count', '>', 0);
                            }
                            break;

                        case 'search':
                            $phone = PhoneNumberHelper::normalize($filterValue);
                            $query->where(function ($q) use ($filterValue, $phone) {
                                $q->where('contact_name', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('phone', 'LIKE', '%' . $phone . '%')
                                    ->orWhereHas('customer', function ($customerQuery) use ($filterValue) {
                                        $customerQuery->where('name', 'LIKE', '%' . $filterValue . '%')
                                            ->orWhere('code', 'LIKE', '%' . $filterValue . '%');
                                    });
                            });
                            break;
                    }
                }
            }

            if ($perPage === null) {
                return $query->get();
            }

            return $query->paginate($perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching whatsapp conversations-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific Whatsapp chat by id
     *
     * @param int $tenantId
     * @param int $whatsappConversationId
     * @return WhatsappConversation
     * @throws Exception
     */
    public function show(int $tenantId, int $whatsappConversationId): WhatsappConversation
    {
        try {
            return WhatsappConversation::with([
                'customer:id,code,name,phone,city',
                'assignedTo:id,name',
            ])->where('tenant_id', '=', $tenantId)->findOrFail($whatsappConversationId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp conversation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new chat
     *
     * @param array $whatsappConversationData
     * @return WhatsappConversation
     * @throws Exception
     */
    public function store(array $whatsappConversationData): WhatsappConversation
    {
        try {
            $whatsappConversation = new WhatsappConversation();
            $whatsappConversation->tenant_id = $whatsappConversationData['tenant_id'];
            $whatsappConversation->customer_id = $whatsappConversationData['customer_id'] ?? null;
            $whatsappConversation->wa_id = $whatsappConversationData['wa_id'];
            $whatsappConversation->phone = $whatsappConversationData['phone'];
            $whatsappConversation->contact_name = $whatsappConversationData['contact_name'] ?? null;
            $whatsappConversation->status = $whatsappConversationData['status'];
            $whatsappConversation->save();

            return $whatsappConversation;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a whatsapp conversation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the chat
     *
     * @param WhatsappConversation $whatsappConversation
     * @param array $whatsappConversationData
     * @return WhatsappConversation
     * @throws Exception
     */
    public function update(
        WhatsappConversation $whatsappConversation,
        array                $whatsappConversationData
    ): WhatsappConversation
    {
        try {
            if (array_key_exists('customer_id', $whatsappConversationData)) $whatsappConversation->customer_id =
                $whatsappConversationData['customer_id'];
            if (isset($whatsappConversationData['contact_name'])) $whatsappConversation->contact_name =
                $whatsappConversationData['contact_name'];
            if (isset($whatsappConversationData['status'])) $whatsappConversation->status =
                $whatsappConversationData['status'];
            if (array_key_exists('handoff_reason', $whatsappConversationData)) $whatsappConversation->handoff_reason =
                $whatsappConversationData['handoff_reason'];
            if (array_key_exists('handoff_summary', $whatsappConversationData)) $whatsappConversation->handoff_summary =
                $whatsappConversationData['handoff_summary'];
            if (array_key_exists('handed_off_at', $whatsappConversationData)) $whatsappConversation->handed_off_at =
                $whatsappConversationData['handed_off_at'];
            if (array_key_exists('assigned_to', $whatsappConversationData)) $whatsappConversation->assigned_to =
                $whatsappConversationData['assigned_to'];
            if (isset($whatsappConversationData['unread_count'])) $whatsappConversation->unread_count =
                $whatsappConversationData['unread_count'];
            if (isset($whatsappConversationData['last_message_at'])) $whatsappConversation->last_message_at =
                $whatsappConversationData['last_message_at'];
            if (isset($whatsappConversationData['last_inbound_at'])) $whatsappConversation->last_inbound_at =
                $whatsappConversationData['last_inbound_at'];
            $whatsappConversation->save();

            return $whatsappConversation;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the whatsapp conversation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Count a tenant's chats by status, and those with unread messages
     *
     * @param int $tenantId
     * @return array{by_status: array<int, int>, unread: int}
     * @throws Exception
     */
    public function summary(int $tenantId): array
    {
        try {
            $byStatus = WhatsappConversation::where('tenant_id', '=', $tenantId)
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
                ->map(fn($total) => (int)$total)
                ->all();

            $unread = WhatsappConversation::where('tenant_id', '=', $tenantId)
                ->where('unread_count', '>', 0)
                ->count();

            return [
                'by_status' => $byStatus,
                'unread' => $unread,
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting whatsapp conversations-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a chat by ID with its business and customer, for the bot (null when gone)
     *
     * @param int $whatsappConversationId
     * @return WhatsappConversation|null
     * @throws Exception
     */
    public function findForBot(int $whatsappConversationId): WhatsappConversation|null
    {
        try {
            return WhatsappConversation::with([
                'tenant:id,name,address,city',
                'customer:id,code,name',
            ])->find($whatsappConversationId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp conversation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a chat by ID and lock its row until the transaction ends
     *
     * @param int $whatsappConversationId
     * @return WhatsappConversation
     * @throws Exception
     */
    public function showForUpdate(int $whatsappConversationId): WhatsappConversation
    {
        try {
            return WhatsappConversation::whereKey($whatsappConversationId)->lockForUpdate()->firstOrFail();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while locking a whatsapp conversation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a tenant's chat with a WhatsApp number and lock its row, if there is one
     *
     * @param int $tenantId
     * @param string $waId
     * @return WhatsappConversation|null
     * @throws Exception
     */
    public function findByWaIdForUpdate(int $tenantId, string $waId): WhatsappConversation|null
    {
        try {
            return WhatsappConversation::where('tenant_id', '=', $tenantId)
                ->where('wa_id', '=', $waId)
                ->lockForUpdate()
                ->first();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp conversation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Add the tokens an AI reply used to the chat's totals
     *
     * @param int $whatsappConversationId
     * @param array{input: int, output: int, cache_read: int, cache_write: int} $usage
     * @return void
     * @throws Exception
     */
    public function addUsage(int $whatsappConversationId, array $usage): void
    {
        try {
            WhatsappConversation::whereKey($whatsappConversationId)->update([
                'ai_input_tokens' => DB::raw('ai_input_tokens + ' . (int)$usage['input']),
                'ai_output_tokens' => DB::raw('ai_output_tokens + ' . (int)$usage['output']),
                'ai_cache_read_tokens' => DB::raw('ai_cache_read_tokens + ' . (int)$usage['cache_read']),
                'ai_cache_write_tokens' => DB::raw('ai_cache_write_tokens + ' . (int)$usage['cache_write']),
            ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while recording whatsapp bot usage-(repository): '
            );

            throw $exception;
        }
    }
}
