<?php

namespace Modules\Hotel\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Hotel\Models\BookingRoom;

/**
 * Normally made through BookingFactory::withRoom(); pass client_id, booking_id and room_id.
 *
 * @extends Factory<BookingRoom>
 */
class BookingRoomFactory extends Factory
{
    protected $model = BookingRoom::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'start_date' => today(),
            'end_date' => today()->addDays(2),
            'daily_rate' => 1500,
        ];
    }
}
