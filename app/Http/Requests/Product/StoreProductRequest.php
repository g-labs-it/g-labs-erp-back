<?php

namespace App\Http\Requests\Product;

use App\Constants\ProductConstant;
use App\Http\Requests\BaseRequest;
use App\Models\ProductVariant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProductRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a product
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'product_category_id' => [
                'nullable',
                'integer',
                Rule::exists('product_categories', 'id')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at'),
            ],
            'is_purchasable' => ['required', 'boolean'],
            'is_manufacturable' => ['required', 'boolean'],
            'unit' => ['required', 'string', Rule::in(ProductConstant::UNITS)],
            'description' => ['nullable', 'string', 'max:5000'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean', Rule::in([ProductConstant::ACTIVE, ProductConstant::INACTIVE])],
            'product_options' => ['nullable', 'array', 'max:3'],
            'product_options.*.name' => ['required', 'string', 'max:100'],
            'product_options.*.values' => ['required', 'array', 'min:1', 'max:50'],
            'product_options.*.values.*' => ['required', 'string', 'max:100'],
            'product_variants' => ['required', 'array', 'min:1', 'max:200'],
            'product_variants.*.option_values' => ['nullable', 'array'],
            'product_variants.*.option_values.*' => ['required', 'string', 'max:100'],
            'product_variants.*.sku' => ['nullable', 'string', 'max:100'],
            'product_variants.*.selling_price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'product_variants.*.wholesale_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'product_variants.*.compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'product_variants.*.opening_stock' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'product_variants.*.opening_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'product_variants.*.is_active' => ['required', 'boolean'],
            'product_variants.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'product_variants.*.remove_image' => ['nullable', 'boolean'],
        ];
    }

    /**
     *
     * Summary: Checks across options and variants that per-field rules can't express
     *
     * @return array
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (!$this->boolean('is_purchasable') && !$this->boolean('is_manufacturable')) {
                    $validator->errors()->add(
                        'is_purchasable',
                        'A product must be purchasable, manufacturable or both.'
                    );

                    return;
                }

                $options = array_values($this->input('product_options') ?? []);
                $variants = array_values($this->input('product_variants') ?? []);

                $this->validateOptions($validator, $options);
                $this->validateVariantCombinations($validator, $options, $variants);
                $this->validateVariantPrices($validator, $variants);
                $this->validateSkus($validator, $variants);
            },
        ];
    }

    /**
     *
     * Summary: Option names, and the values within each option, must be unique
     *
     * @param Validator $validator
     * @param array $options
     * @return void
     */
    private function validateOptions(Validator $validator, array $options): void
    {
        $names = [];

        foreach ($options as $optionIndex => $option) {
            $name = mb_strtolower(trim($option['name']));

            if (in_array($name, $names, true)) {
                $validator->errors()->add(
                    'product_options.' . $optionIndex . '.name',
                    'Each option needs a different name.'
                );
            }

            $names[] = $name;

            $values = array_map(fn($value) => mb_strtolower(trim($value)), $option['values']);

            if (count($values) !== count(array_unique($values))) {
                $validator->errors()->add(
                    'product_options.' . $optionIndex . '.values',
                    'An option can\'t list the same value twice.'
                );
            }
        }
    }

    /**
     *
     * Summary: Each variant picks one value of every option, and no two variants pick the same set
     * A product without options has exactly one variant.
     *
     * @param Validator $validator
     * @param array $options
     * @param array $variants
     * @return void
     */
    private function validateVariantCombinations(Validator $validator, array $options, array $variants): void
    {
        if (!$options && count($variants) !== 1) {
            $validator->errors()->add('product_variants', 'A product without options has exactly one variant.');

            return;
        }

        $combinations = [];

        foreach ($variants as $variantIndex => $variant) {
            $values = array_values($variant['option_values'] ?? []);

            if (count($values) !== count($options)) {
                $validator->errors()->add(
                    'product_variants.' . $variantIndex . '.option_values',
                    'Pick a value for every option.'
                );
                continue;
            }

            foreach ($values as $optionIndex => $value) {
                $allowed = array_map(
                    fn($allowedValue) => mb_strtolower(trim($allowedValue)),
                    $options[$optionIndex]['values']
                );

                if (!in_array(mb_strtolower(trim($value)), $allowed, true)) {
                    $validator->errors()->add(
                        'product_variants.' . $variantIndex . '.option_values',
                        '"' . $value . '" is not a value of ' . $options[$optionIndex]['name'] . '.'
                    );
                    continue 2;
                }
            }

            $combination = mb_strtolower(implode('|', array_map('trim', $values)));

            if (in_array($combination, $combinations, true)) {
                $validator->errors()->add(
                    'product_variants.' . $variantIndex . '.option_values',
                    'This variant is listed twice.'
                );
            }

            $combinations[] = $combination;
        }
    }

    /**
     *
     * Summary: A compare-at ("was") price only makes sense above the selling price
     *
     * @param Validator $validator
     * @param array $variants
     * @return void
     */
    private function validateVariantPrices(Validator $validator, array $variants): void
    {
        foreach ($variants as $variantIndex => $variant) {
            if (!isset($variant['compare_at_price'], $variant['selling_price'])) {
                continue;
            }

            if ((float)$variant['compare_at_price'] <= (float)$variant['selling_price']) {
                $validator->errors()->add(
                    'product_variants.' . $variantIndex . '.compare_at_price',
                    'The compare-at price must be higher than the selling price.'
                );
            }
        }
    }

    /**
     *
     * Summary: SKUs must be unique within the request and among the tenant's other variants
     *
     * @param Validator $validator
     * @param array $variants
     * @return void
     */
    private function validateSkus(Validator $validator, array $variants): void
    {
        $skus = [];

        foreach ($variants as $variantIndex => $variant) {
            $sku = trim($variant['sku'] ?? '');

            if ($sku === '') {
                continue;
            }

            if (in_array(mb_strtolower($sku), array_map('mb_strtolower', $skus), true)) {
                $validator->errors()->add(
                    'product_variants.' . $variantIndex . '.sku',
                    'This SKU is used by another variant.'
                );
            }

            $skus[$variantIndex] = $sku;
        }

        if (!$skus) {
            return;
        }

        $takenSkus = ProductVariant::where('tenant_id', '=', $this->user()->effectiveTenantId())
            ->whereIn('sku', array_values($skus))
            ->when($this->route('productId'), fn($query, $productId) => $query->where('product_id', '!=', $productId))
            ->pluck('sku')
            ->map(fn($sku) => mb_strtolower($sku))
            ->all();

        foreach ($skus as $variantIndex => $sku) {
            if (in_array(mb_strtolower($sku), $takenSkus, true)) {
                $validator->errors()->add(
                    'product_variants.' . $variantIndex . '.sku',
                    'This SKU is already used by another product.'
                );
            }
        }
    }
}
