<?php

namespace Database\Factories;

use App\Models\Client;
use App\Services\ClientProvisioner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'contact_person' => fake()->name(),
            'email' => fake()->unique()->companyEmail(),
            'phone' => '01'.fake()->numerify('#########'),
            'address' => fake()->address(),
            'primary_color' => fake()->hexColor(),
            'timezone' => 'Asia/Dhaka',
            'is_super' => false,
            'is_active' => true,
        ];
    }

    /**
     * The platform owner whose users can monitor every client.
     */
    public function super(): static
    {
        return $this->state(fn (array $attributes) => ['is_super' => true]);
    }

    /**
     * A client whose users may no longer sign in.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    /**
     * Create the default roles (admin, manager, user, and super-admin for the super client).
     */
    public function withDefaultRoles(): static
    {
        return $this->afterCreating(fn (Client $client) => app(ClientProvisioner::class)->provisionRoles($client));
    }
}
