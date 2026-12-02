<?php

namespace Modules\Hotel\Database\Seeders;

use App\Models\Client;
use App\Services\ClientProvisioner;
use Illuminate\Database\Seeder;
use Modules\Hotel\Enums\StockMovementType;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\ItemCategory;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Models\RoomType;
use Modules\Hotel\Services\BookingService;
use Modules\Hotel\Services\HotelProvisioner;
use Modules\Hotel\Services\StayCalculator;
use Modules\Hotel\Services\StockService;

class HotelDatabaseSeeder extends Seeder
{
    /**
     * Production-safe: hotel permissions and roles plus default hotel data for
     * every client. Demo rooms only outside production.
     */
    public function run(ClientProvisioner $clientProvisioner, HotelProvisioner $hotelProvisioner): void
    {
        Client::query()->each(function (Client $client) use ($clientProvisioner, $hotelProvisioner) {
            $clientProvisioner->provisionRoles($client);
            $hotelProvisioner->provision($client);
        });

        if (! app()->environment('production')) {
            Client::query()->where('is_super', false)->each(function (Client $client) {
                $this->seedDemoRooms($client);
                $this->seedDemoBoarders($client);
                $this->seedDemoBookings($client);
                $this->seedDemoItems($client);
            });
        }
    }

    private function seedDemoBoarders(Client $client): void
    {
        if (Boarder::query()->withoutGlobalScopes()->where('client_id', $client->id)->exists()) {
            return;
        }

        Boarder::factory()->count(8)->for($client)->create();
        Boarder::factory()->count(3)->withNationalId()->for($client)->create();
        Boarder::factory()->blacklisted()->for($client)->create();
    }

    /** A few items in the default categories, with opening stock written to the ledger. */
    private function seedDemoItems(Client $client): void
    {
        if (Item::query()->withoutGlobalScopes()->where('client_id', $client->id)->exists()) {
            return;
        }

        $categories = ItemCategory::query()->withoutGlobalScopes()->where('client_id', $client->id)->pluck('id', 'name');

        $items = [
            ['Food', 'Rice', 'plate', 40, true, false, 200],
            ['Food', 'Chicken biryani', 'plate', 220, true, false, 60],
            ['Food', 'Tea', 'cup', 15, false, false, 0],
            ['Linen & Bedding', 'Bed sheet', 'piece', 0, true, true, 40],
            ['Linen & Bedding', 'Pillow', 'piece', 0, true, true, 30],
            ['Linen & Bedding', 'Extra bed', 'day', 300, false, false, 0],
            ['Recreation', 'Swimming (1 hr)', 'hour', 150, false, false, 0],
            ['Laundry', 'Laundry', 'kg', 80, false, false, 0],
        ];

        foreach ($items as [$categoryName, $name, $unit, $price, $tracked, $returnable, $openingStock]) {
            if (! $categories->has($categoryName)) {
                continue;
            }

            $item = new Item([
                'item_category_id' => $categories[$categoryName],
                'name' => $name, 'unit' => $unit, 'price' => $price,
                'track_stock' => $tracked, 'is_returnable' => $returnable,
                'reorder_level' => $tracked ? 10 : null,
            ]);
            $item->client_id = $client->id;
            $item->save();

            if ($openingStock > 0) {
                app(StockService::class)->move($item, StockMovementType::Adjustment, (string) $openingStock, note: __('hotel::hotel.opening_stock'));
            }
        }
    }

    /** Two guests in the house (one open stay) and one reservation, through the real booking rules. */
    private function seedDemoBookings(Client $client): void
    {
        if (Booking::query()->withoutGlobalScopes()->where('client_id', $client->id)->exists()) {
            return;
        }

        $bookings = app(BookingService::class);
        $today = app(StayCalculator::class)->today($client->id);
        $rooms = Room::query()->withoutGlobalScopes()->where('client_id', $client->id)->orderBy('room_number')->get();
        $boarders = Boarder::query()->withoutGlobalScopes()->where('client_id', $client->id)->where('is_blacklisted', false)->get();

        if ($rooms->count() < 3 || $boarders->count() < 3) {
            return;
        }

        $bookings->create($client->id, $boarders[0], ['check_in_date' => $today, 'check_out_date' => $today->addDays(3), 'room_ids' => [$rooms[0]->id], 'check_in_now' => true]);
        $bookings->create($client->id, $boarders[1], ['check_in_date' => $today, 'check_out_date' => null, 'room_ids' => [$rooms[1]->id], 'check_in_now' => true]);
        $bookings->create($client->id, $boarders[2], ['check_in_date' => $today->addDays(2), 'check_out_date' => $today->addDays(5), 'room_ids' => [$rooms[2]->id]]);
    }

    private function seedDemoRooms(Client $client): void
    {
        if (RoomType::query()->withoutGlobalScopes()->where('client_id', $client->id)->exists()) {
            return;
        }

        $types = [
            ['name' => 'Single', 'default_capacity' => 1, 'default_daily_rate' => 1000],
            ['name' => 'Double', 'default_capacity' => 2, 'default_daily_rate' => 1800],
            ['name' => 'Family', 'default_capacity' => 4, 'default_daily_rate' => 3000],
        ];

        foreach ($types as $index => $type) {
            $roomType = RoomType::factory()->for($client)->create($type + ['description' => null]);

            foreach (range(1, 4) as $number) {
                Room::factory()->for($client)->create([
                    'room_type_id' => $roomType->id,
                    'room_number' => (string) (($index + 1) * 100 + $number),
                    'block' => 'A',
                    'floor' => (string) ($index + 1),
                    'capacity' => $type['default_capacity'],
                ]);
            }
        }
    }
}
