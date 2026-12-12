<?php

namespace App\Http\Requests;

use App\Enums\ReturnCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'qr_id' => ['required', 'string', 'max:255'],
            'condition' => ['required', Rule::enum(ReturnCondition::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'qr_id' => 'QR ID',
        ];
    }
}
