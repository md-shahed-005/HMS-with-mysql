<?php

namespace Modules\Hotel\Http\Requests\Concerns;

use Illuminate\Validation\Rule;
use Modules\Hotel\Models\Booking;

/**
 * Fields every charge line shares: quantity, discount, and the optional
 * room and boarder of this booking it is for.
 */
trait ChargeLineRules
{
    /**
     * @return array<string, list<mixed>>
     */
    protected function lineRules(): array
    {
        /** @var Booking $booking */
        $booking = $this->route('booking');

        return [
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'booking_room_id' => ['nullable', 'integer', Rule::exists('hotel_booking_rooms', 'id')->where('booking_id', $booking->id)],
            'boarder_id' => ['nullable', 'integer', Rule::exists('hotel_booking_occupants', 'boarder_id')->where('booking_id', $booking->id)],
        ];
    }

    /**
     * The line, with the discount kept only for staff allowed to give one.
     *
     * @return array{quantity: string, discount: string, booking_room_id: ?int, boarder_id: ?int}
     */
    public function lineData(): array
    {
        return [
            'quantity' => (string) $this->validated('quantity'),
            'discount' => $this->user()->can('charges.discount') ? (string) ($this->validated('discount') ?? '0') : '0',
            'booking_room_id' => $this->filled('booking_room_id') ? $this->integer('booking_room_id') : null,
            'boarder_id' => $this->filled('boarder_id') ? $this->integer('boarder_id') : null,
        ];
    }
}
