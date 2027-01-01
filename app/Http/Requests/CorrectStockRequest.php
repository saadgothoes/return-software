<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Setting a product's stock to the number that is really there. `seen` is the stock the
 * page showed, so a correction never overwrites a dispatch or return made meanwhile.
 */
class CorrectStockRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'correct_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'seen' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'correct_stock' => 'stock',
        ];
    }
}
