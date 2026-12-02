<?php

namespace Modules\Hotel\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Hotel\Http\Requests\Concerns\PicksBoarder;
use Modules\Hotel\Models\BookingRoom;

/** Put an existing or quick-added boarder in one room of the booking. */
class BookingOccupantRequest extends FormRequest
{
    use PicksBoarder;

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
            'booking_room_id' => ['required', 'integer', Rule::exists('hotel_booking_rooms', 'id')->where('booking_id', $this->route('booking')->id)],
            ...$this->boarderRules(),
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkBlacklist($validator)];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->boarderMessages();
    }

    public function bookingRoom(): BookingRoom
    {
        return $this->route('booking')->bookingRooms()->findOrFail($this->integer('booking_room_id'));
    }

    public function boarderClientId(): ?int
    {
        return $this->route('booking')->client_id;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareBoarderInput();
    }
}
