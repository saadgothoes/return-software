<?php

namespace App\Http\Requests;

use App\Enums\Platform;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnListRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'platform' => ['nullable', Rule::enum(Platform::class)],
        ];
    }

    public function day(): ?CarbonImmutable
    {
        return $this->filled('date') ? CarbonImmutable::parse($this->string('date')->toString()) : null;
    }

    /**
     * The first day of the month on the calendar. A picked day decides the month.
     */
    public function month(): CarbonImmutable
    {
        $month = $this->filled('month')
            ? CarbonImmutable::createFromFormat('!Y-m', $this->string('month')->toString())
            : CarbonImmutable::today();

        return ($this->day() ?? $month)->startOfMonth();
    }

    public function platform(): ?Platform
    {
        return $this->enum('platform', Platform::class);
    }
}
