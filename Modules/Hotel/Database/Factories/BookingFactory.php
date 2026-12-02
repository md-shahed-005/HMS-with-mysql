<?php

namespace Modules\Hotel\Database\Factories;

use App\Models\Client;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Hotel\Enums\BookingSource;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingOccupant;
use Modules\Hotel\Models\BookingRoom;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Services\SequenceGenerator;

/**
 * A reservation for two nights from its check-in date (today by default). Use withRoom() to give it a room
 * span with the primary boarder in it.
 *
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'primary_boarder_id' => fn (array $attributes) => Boarder::factory()->create(['client_id' => $attributes['client_id']])->id,
            'booking_no' => fn (array $attributes) => app(SequenceGenerator::class)->next('booking', $attributes['client_id']),
            'check_in_date' => today(),
            'check_out_date' => fn (array $attributes) => CarbonImmutable::parse($attributes['check_in_date'])->addDays(2),
            'status' => BookingStatus::Reserved,
            'source' => BookingSource::Phone,
        ];
    }

    /**
     * A guest already in the house.
     */
    public function checkedIn(): static
    {
        return $this->state(fn (array $attributes) => ['status' => BookingStatus::CheckedIn, 'checked_in_at' => now()]);
    }

    /**
     * A stay with no planned check-out date.
     */
    public function openStay(): static
    {
        return $this->state(fn (array $attributes) => ['check_out_date' => null]);
    }

    /**
     * A booking that was called off.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => ['status' => BookingStatus::Cancelled, 'cancel_reason' => 'Plans changed']);
    }

    /**
     * Hold the given room for the booking's dates, with the primary boarder in it.
     */
    public function withRoom(Room $room): static
    {
        return $this->state(fn (array $attributes) => ['client_id' => $room->client_id])
            ->afterCreating(function (Booking $booking) use ($room) {
                $span = BookingRoom::factory()->create([
                    'client_id' => $booking->client_id,
                    'booking_id' => $booking->id,
                    'room_id' => $room->id,
                    'start_date' => $booking->check_in_date,
                    'end_date' => $booking->check_out_date,
                    'daily_rate' => $room->effectiveDailyRate(),
                ]);

                $occupant = new BookingOccupant(['boarder_id' => $booking->primary_boarder_id, 'start_date' => $booking->check_in_date, 'is_primary' => true]);
                $occupant->client_id = $booking->client_id;
                $occupant->booking_id = $booking->id;
                $occupant->booking_room_id = $span->id;
                $occupant->save();
            });
    }
}
