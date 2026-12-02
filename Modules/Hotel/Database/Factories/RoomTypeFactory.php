<?php

namespace Modules\Hotel\Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Hotel\Models\RoomType;

/**
 * @extends Factory<RoomType>
 */
class RoomTypeFactory extends Factory
{
    protected $model = RoomType::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'name' => fake()->unique()->randomElement(['Single', 'Double', 'Twin', 'Deluxe', 'Family', 'Suite', 'Dormitory']).' '.fake()->unique()->numberBetween(1, 9999),
            'description' => fake()->sentence(),
            'default_capacity' => fake()->numberBetween(1, 4),
            'default_daily_rate' => fake()->randomElement([800, 1200, 1500, 2500, 4000]),
            'is_active' => true,
        ];
    }

    /**
     * A room type staff may no longer pick for new rooms.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
