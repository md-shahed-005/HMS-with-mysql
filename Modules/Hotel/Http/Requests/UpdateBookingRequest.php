<?php

namespace Modules\Hotel\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Hotel\Enums\BookingSource;

/**
 * Planned dates, source and notes of a booking. Setting a check-out date on
 * an open stay frees its room for later reservations.
 */
class UpdateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission is enforced in the controller
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'check_in_date' => ['required', 'date_format:Y-m-d'],
            'check_out_date' => ['nullable', 'date_format:Y-m-d', 'after:check_in_date'],
            'source' => ['nullable', Rule::enum(BookingSource::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function checkInDate(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('check_in_date'));
    }

    public function checkOutDate(): ?CarbonImmutable
    {
        return $this->filled('check_out_date') ? CarbonImmutable::parse($this->validated('check_out_date')) : null;
    }
}
