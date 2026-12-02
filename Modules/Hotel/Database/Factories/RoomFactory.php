<?php

namespace Modules\Hotel\Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Hotel\Enums\RoomStatus;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Models\RoomType;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * Define the model's default state. The room type belongs to the room's client.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'room_type_id' => fn (array $attributes) => RoomType::factory()->create(['client_id' => $attributes['client_id']])->id,
            'room_number' => (string) fake()->unique()->numberBetween(100, 99999),
            'block' => fake()->randomElement(['A', 'B', null]),
            'floor' => (string) fake()->numberBetween(1, 6),
            'capacity' => fake()->numberBetween(1, 4),
            'daily_rate' => null,
            'features' => fake()->randomElements(config('hotel.room_features'), 2),
            'status' => RoomStatus::Active,
        ];
    }

    /**
     * A room that is being repaired and cannot be booked.
     */
    public function maintenance(): static
    {
        return $this->state(fn (array $attributes) => ['status' => RoomStatus::Maintenance]);
    }

    /**
     * A room taken out of use.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['status' => RoomStatus::Inactive]);
    }
}
