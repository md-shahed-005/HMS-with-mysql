<?php

namespace Modules\Hotel\Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Hotel\Enums\Gender;
use Modules\Hotel\Enums\IdType;
use Modules\Hotel\Models\Boarder;

/**
 * @extends Factory<Boarder>
 */
class BoarderFactory extends Factory
{
    protected $model = Boarder::class;

    /**
     * Only the required fields plus a few common ones; the code is generated on save.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'name' => fake()->name(),
            'phone' => '01'.fake()->randomElement([3, 5, 6, 7, 8, 9]).fake()->numerify('########'),
            'gender' => fake()->randomElement(Gender::cases()),
            'occupation' => fake()->jobTitle(),
            'present_address' => fake()->address(),
        ];
    }

    /**
     * A boarder with a 10-digit national ID.
     */
    public function withNationalId(): static
    {
        return $this->state(fn (array $attributes) => [
            'id_type' => IdType::Nid,
            'id_number' => fake()->unique()->numerify('##########'),
        ]);
    }

    /**
     * A boarder staff were warned about.
     */
    public function blacklisted(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_blacklisted' => true,
            'blacklist_reason' => 'Left without paying',
        ]);
    }
}
