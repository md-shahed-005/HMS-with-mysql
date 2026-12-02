<?php

namespace Modules\Hotel\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Another room for an open booking, from a start date to the booking's check-out. */
class AddBookingRoomRequest extends FormRequest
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
            'room_id' => ['required', 'integer', Rule::exists('hotel_rooms', 'id')->where('client_id', $this->route('booking')->client_id)->whereNull('deleted_at')],
            'start_date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function startDate(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('start_date'));
    }
}
