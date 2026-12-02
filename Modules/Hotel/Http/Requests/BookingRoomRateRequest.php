<?php

namespace Modules\Hotel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Staff override of a room span's copied daily rate and billed days. */
class BookingRoomRateRequest extends FormRequest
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
            'daily_rate' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'billed_days_override' => ['nullable', 'integer', 'min:0', 'max:3650'],
        ];
    }
}
