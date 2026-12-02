<?php

namespace Modules\Hotel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Move a booking room's occupants to another room of the same client. */
class TransferRoomRequest extends FormRequest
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
        ];
    }
}
