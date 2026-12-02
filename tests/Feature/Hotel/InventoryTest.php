<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use App\Services\ClientProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Enums\StockMovementType;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\ItemCategory;
use Modules\Hotel\Models\StockMovement;
use Modules\Hotel\Services\StockService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private function userOf(Client $client, string $role = 'manager'): User
    {
        return User::factory()->for($client)->withRole($role)->create();
    }

    /** @return array<string, mixed> */
    private function itemPayload(ItemCategory $category, array $overrides = []): array
    {
        return $overrides + [
            'item_category_id' => $category->id,
            'name' => 'Chicken biryani',
            'unit' => 'plate',
            'price' => '220',
            'is_active' => '1',
        ];
    }

    public function test_a_new_client_gets_the_default_item_categories(): void
    {
        $client = app(ClientProvisioner::class)->create(
            ['name' => 'Hill View'],
            ['name' => 'Owner', 'email' => 'owner@hillview.test', 'password' => 'password123'],
        );

        $this->assertSame(
            ItemCategory::DEFAULTS,
            ItemCategory::query()->withoutGlobalScopes()->where('client_id', $client->id)->orderBy('sort_order')->pluck('name')->all(),
        );
    }

    public function test_manager_adds_a_tracked_item_with_opening_stock(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $category = ItemCategory::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.items.store'), $this->itemPayload($category, ['track_stock' => '1', 'opening_stock' => '40', 'reorder_level' => '10']))
            ->assertRedirect(route('admin.hotel.items.index'));

        $item = Item::query()->withoutGlobalScopes()->where('name', 'Chicken biryani')->firstOrFail();
        $this->assertSame($client->id, $item->client_id);
        $this->assertSame('40.00', $item->stock_qty);

        $movement = $item->movements()->sole();
        $this->assertSame(StockMovementType::Adjustment, $movement->type);
        $this->assertSame('40.00', $movement->quantity);
        $this->assertSame('40.00', $movement->balance_after);
    }

    public function test_untracked_item_ignores_opening_stock(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $category = ItemCategory::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.items.store'), $this->itemPayload($category, ['name' => 'Swimming', 'opening_stock' => '5']))
            ->assertSessionHasNoErrors();

        $item = Item::query()->withoutGlobalScopes()->where('name', 'Swimming')->firstOrFail();
        $this->assertSame('0.00', $item->stock_qty);
        $this->assertSame(0, $item->movements()->count());
    }

    public function test_returnable_item_must_track_stock(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.items.store'), $this->itemPayload(ItemCategory::factory()->for($client)->create(), ['name' => 'Pillow', 'is_returnable' => '1']))
            ->assertSessionHasErrors(['is_returnable' => 'A returnable item must track stock.']);
    }

    public function test_item_name_is_unique_within_the_client_only(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $category = ItemCategory::factory()->for($client)->create();
        Item::factory()->for($client)->create(['name' => 'Rice', 'item_category_id' => $category->id]);
        Item::factory()->create(['name' => 'Tea']);
        $manager = $this->userOf($client);

        $this->actingAs($manager)->post(route('admin.hotel.items.store'), $this->itemPayload($category, ['name' => 'Rice']))
            ->assertSessionHasErrors(['name' => 'The name has already been taken.']);

        $this->actingAs($manager)->post(route('admin.hotel.items.store'), $this->itemPayload($category, ['name' => 'Tea']))
            ->assertSessionHasNoErrors();
    }

    public function test_used_item_can_only_be_deactivated(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $item = Item::factory()->for($client)->tracked(0)->create();
        app(StockService::class)->move($item, StockMovementType::Purchase, '10');

        $this->actingAs($this->userOf($client))
            ->delete(route('admin.hotel.items.destroy', $item))
            ->assertSessionHas('error', 'This item has been used. Set it to inactive instead.');

        $this->assertNotSoftDeleted($item);
    }

    public function test_category_with_items_cannot_be_deleted(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $item = Item::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->delete(route('admin.hotel.item-categories.destroy', $item->category))
            ->assertSessionHas('error', 'This category still has items. Move or delete them first.');

        $this->assertNotSoftDeleted($item->category);
    }

    public function test_low_stock_filter_lists_items_at_or_below_their_reorder_level(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        Item::factory()->for($client)->tracked(5)->create(['name' => 'Running Low', 'reorder_level' => 5]);
        Item::factory()->for($client)->tracked(50)->create(['name' => 'Plenty Left', 'reorder_level' => 5]);

        $this->actingAs($this->userOf($client, 'receptionist'))
            ->get(route('admin.hotel.items.index', ['stock' => 'low']))
            ->assertOk()
            ->assertSee('Running Low')
            ->assertDontSee('Plenty Left');
    }

    public function test_receptionist_cannot_manage_items(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client, 'receptionist'))
            ->post(route('admin.hotel.items.store'), $this->itemPayload(ItemCategory::factory()->for($client)->create()))
            ->assertForbidden();
    }

    public static function itemEndpoints(): array
    {
        return [
            'edit form' => ['get', 'admin.hotel.items.edit'],
            'update' => ['put', 'admin.hotel.items.update'],
            'delete' => ['delete', 'admin.hotel.items.destroy'],
        ];
    }

    #[DataProvider('itemEndpoints')]
    public function test_item_of_another_client_is_not_found(string $method, string $routeName): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $foreignItem = Item::factory()->create(['name' => 'Original']);

        $this->actingAs($this->userOf($client, 'admin'))
            ->{$method}(route($routeName, $foreignItem), ['name' => 'Hijacked'])
            ->assertNotFound();

        $this->assertDatabaseHas('hotel_items', ['id' => $foreignItem->id, 'name' => 'Original', 'deleted_at' => null]);
    }

    // ---- stock screen ------------------------------------------------------

    public function test_purchase_adds_stock_with_its_cost(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $item = Item::factory()->for($client)->tracked(5)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.stock.store'), ['item_id' => $item->id, 'type' => 'purchase', 'quantity' => '20', 'unit_cost' => '35.50', 'note' => 'Bazar'])
            ->assertSessionHasNoErrors();

        $this->assertSame('25.00', $item->fresh()->stock_qty);
        $movement = $item->movements()->sole();
        $this->assertSame('35.50', $movement->unit_cost);
        $this->assertSame('25.00', $movement->balance_after);
    }

    public function test_adjustment_may_reduce_stock(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $item = Item::factory()->for($client)->tracked(10)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.stock.store'), ['item_id' => $item->id, 'type' => 'adjustment', 'quantity' => '-3'])
            ->assertSessionHasNoErrors();

        $this->assertSame('7.00', $item->fresh()->stock_qty);
    }

    public function test_damage_cannot_take_stock_below_zero(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $item = Item::factory()->for($client)->tracked(2)->create(['name' => 'Glass']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.stock.store'), ['item_id' => $item->id, 'type' => 'damage', 'quantity' => '3'])
            ->assertSessionHasErrors(['quantity' => 'Not enough Glass in stock (2 left).']);

        $this->assertSame('2.00', $item->fresh()->stock_qty);
        $this->assertSame(0, StockMovement::query()->withoutGlobalScopes()->count());
    }

    public function test_negative_stock_is_allowed_when_the_client_turns_it_on(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        HotelSetting::forClient($client)->update(['allow_negative_stock' => true]);
        $item = Item::factory()->for($client)->tracked(2)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.stock.store'), ['item_id' => $item->id, 'type' => 'damage', 'quantity' => '3'])
            ->assertSessionHasNoErrors();

        $this->assertSame('-1.00', $item->fresh()->stock_qty);
    }

    public function test_stock_cannot_be_recorded_for_an_untracked_item(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $item = Item::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.stock.store'), ['item_id' => $item->id, 'type' => 'purchase', 'quantity' => '5'])
            ->assertSessionHasErrors(['item_id' => 'Pick an item that tracks stock.']);
    }

    public function test_receptionist_cannot_record_stock(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $item = Item::factory()->for($client)->tracked(5)->create();

        $this->actingAs($this->userOf($client, 'receptionist'))
            ->post(route('admin.hotel.stock.store'), ['item_id' => $item->id, 'type' => 'purchase', 'quantity' => '5'])
            ->assertForbidden();

        $this->assertSame('5.00', $item->fresh()->stock_qty);
    }
}
