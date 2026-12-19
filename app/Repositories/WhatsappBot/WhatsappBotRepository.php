<?php

namespace App\Repositories\WhatsappBot;

use App\Constants\ProductConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariant;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class WhatsappBotRepository
{
    /**
     *
     * Summary: Find a tenant's active products for the bot: variants whose name, SKU, product
     * name, code, description or category match all the words (or any of them)
     *
     * @param int $tenantId
     * @param array<int, string> $words
     * @param bool $matchAll
     * @param int $limit
     * @return Collection
     * @throws Exception
     */
    public function searchVariants(int $tenantId, array $words, bool $matchAll, int $limit): Collection
    {
        try {
            $query = ProductVariant::with([
                'product:id,name,description,is_manufacturable,product_category_id',
                'product.category:id,name',
            ])->where('tenant_id', '=', $tenantId)
                ->where('is_active', '=', ProductConstant::ACTIVE)
                ->whereHas('product', function ($productQuery) {
                    $productQuery->where('is_active', '=', ProductConstant::ACTIVE);
                });

            $query->where(function ($wordsQuery) use ($words, $matchAll) {
                foreach ($words as $word) {
                    $matchWord = function (Builder $wordQuery) use ($word) {
                        $like = '%' . $word . '%';
                        $wordQuery->where('name', 'LIKE', $like)
                            ->orWhere('sku', 'LIKE', $like)
                            ->orWhereHas('product', function ($productQuery) use ($like) {
                                $productQuery->where('name', 'LIKE', $like)
                                    ->orWhere('code', 'LIKE', $like)
                                    ->orWhere('description', 'LIKE', $like)
                                    ->orWhereHas('category', function ($categoryQuery) use ($like) {
                                        $categoryQuery->where('name', 'LIKE', $like);
                                    });
                            });
                    };

                    $matchAll ? $wordsQuery->where($matchWord) : $wordsQuery->orWhere($matchWord);
                }
            });

            return $query->orderBy('product_id')->orderBy('position')->limit($limit)->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while searching products for the whatsapp bot-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a tenant's latest orders placed by the customer with this phone number
     *
     * @param int $tenantId
     * @param string $phone
     * @param int $limit
     * @return Collection
     * @throws Exception
     */
    public function ordersByCustomerPhone(int $tenantId, string $phone, int $limit): Collection
    {
        try {
            return Order::with([
                'items:id,order_id,product_name,variant_name,quantity',
            ])->where('tenant_id', '=', $tenantId)
                ->whereHas('customer', function ($customerQuery) use ($phone) {
                    $customerQuery->where('phone', '=', $phone)
                        ->orWhere('phone_other', '=', $phone);
                })
                ->orderByDesc('id')
                ->limit($limit)
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching orders for the whatsapp bot-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a tenant's customer with this phone number (main number first), if there is one
     *
     * @param int $tenantId
     * @param string $phone
     * @return Customer|null
     * @throws Exception
     */
    public function customerByPhone(int $tenantId, string $phone): Customer|null
    {
        try {
            return Customer::where('tenant_id', '=', $tenantId)
                ->where(function ($phoneQuery) use ($phone) {
                    $phoneQuery->where('phone', '=', $phone)
                        ->orWhere('phone_other', '=', $phone);
                })
                ->orderByRaw('phone = ? DESC', [$phone])
                ->orderBy('id')
                ->first();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a customer for the whatsapp bot-(repository): '
            );

            throw $exception;
        }
    }
}
