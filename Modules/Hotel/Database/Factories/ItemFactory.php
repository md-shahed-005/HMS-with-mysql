<?php

namespace Modules\Hotel\Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\ItemCategory;

/**
 * An untracked item (price only). Use tracked() or returnable() for stock.
 *
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    protected $model = Item::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'item_category_id' => fn (array $attributes) => ItemCategory::factory()->create(['client_id' => $attributes['client_id']])->id,
            'name' => fake()->unique()->randomElement(['Rice', 'Biryani', 'Tea', 'Swimming', 'Laundry', 'Towel']).' '.fake()->unique()->numberBetween(1, 99999),
            'unit' => 'piece',
            'price' => fake()->randomElement([20, 50, 120, 250]),
            'track_stock' => false,
            'is_returnable' => false,
            'is_active' => true,
        ];
    }

    /**
     * A consumable whose stock is counted (food, toiletries).
     */
    public function tracked(int|string $stock = 50): static
    {
        return $this->state(fn (array $attributes) => ['track_stock' => true, 'stock_qty' => $stock]);
    }

    /**
     * Goes out to the boarder and comes back (bed sheet, pillow).
     */
    public function returnable(int|string $stock = 20): static
    {
        return $this->state(fn (array $attributes) => ['track_stock' => true, 'is_returnable' => true, 'stock_qty' => $stock]);
    }

    /**
     * No longer offered.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
