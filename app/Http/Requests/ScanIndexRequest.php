<?php

namespace App\Http\Requests;

class ScanIndexRequest extends DateRangeRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'qr' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'in:dispatch,return,damaged'],
        ];
    }
}
