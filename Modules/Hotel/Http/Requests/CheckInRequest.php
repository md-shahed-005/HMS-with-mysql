<?php

namespace Modules\Hotel\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Hotel\Models\Booking;

/**
 * Check-in, optionally taking the security deposit and an advance. It stops
 * for confirmation when a blacklisted boarder stays in the booking.
 */
class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission is enforced in the controller
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'acknowledge_blacklist' => ['boolean'],
            'deposit' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'advance' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    /** Security deposit taken at check-in ('0' when none). */
    public function deposit(): string
    {
        return (string) ($this->validated('deposit') ?? '0');
    }

    /** Money paid toward the bill at check-in ('0' when none). */
    public function advance(): string
    {
        return (string) ($this->validated('advance') ?? '0');
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Booking $booking */
            $booking = $this->route('booking');

            $blacklisted = $booking->occupants()->whereNull('end_date')
                ->whereHas('boarder', fn ($boarder) => $boarder->where('is_blacklisted', true))
                ->with('boarder')
                ->get()
                ->pluck('boarder.name');

            if ($blacklisted->isNotEmpty() && ! $this->boolean('acknowledge_blacklist')) {
                $validator->errors()->add('acknowledge_blacklist', __('hotel::hotel.blacklisted_occupants', ['names' => $blacklisted->implode(', ')]));
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['acknowledge_blacklist' => $this->boolean('acknowledge_blacklist')]);
    }
}
