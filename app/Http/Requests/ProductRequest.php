<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used for both creating and editing a product. Neither sets `stock` directly: a new
 * product takes its first units and an edit can add more, both through InventoryService.
 */
class ProductRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $product = $this->route('product');

        $rules = [
            'name' => ['required', 'string', 'max:150', Rule::unique('products', 'name')->where('user_id', $this->user()->id)->ignore($product)],
            'sku' => ['nullable', 'string', 'max:60', Rule::unique('products', 'sku')->where('user_id', $this->user()->id)->ignore($product)],
            'weight_grams' => ['required', 'integer', 'min:1', 'max:10000000'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($product === null) {
            $rules['stock'] = ['required', 'integer', 'min:0', 'max:1000000'];
        } else {
            $rules['add_stock'] = ['nullable', 'integer', 'min:1', 'max:1000000'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'weight_grams' => 'weight',
        ];
    }
}
