<?php

namespace Modules\Hotel\Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Hotel\Models\ItemCategory;

/**
 * @extends Factory<ItemCategory>
 */
class ItemCategoryFactory extends Factory
{
    protected $model = ItemCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'name' => fake()->unique()->word().' '.fake()->unique()->numberBetween(1, 99999),
            'sort_order' => 0,
        ];
    }
}
