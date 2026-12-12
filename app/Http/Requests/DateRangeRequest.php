<?php

namespace App\Http\Requests;

use App\Enums\Platform;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Optional from/to/platform filters shared by the dashboard, damage list and scan history.
 */
class DateRangeRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'platform' => ['nullable', Rule::enum(Platform::class)],
        ];
    }

    public function from(): ?CarbonImmutable
    {
        return $this->filled('from') ? CarbonImmutable::parse($this->string('from')->toString())->startOfDay() : null;
    }

    public function to(): ?CarbonImmutable
    {
        return $this->filled('to') ? CarbonImmutable::parse($this->string('to')->toString())->endOfDay() : null;
    }

    public function platform(): ?Platform
    {
        return $this->enum('platform', Platform::class);
    }
}
