<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Hotel\Enums\ChargeType;
use Modules\Hotel\Enums\PaymentMethod;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Services\ChargeService;
use Modules\Hotel\Services\InvoiceService;
use Modules\Hotel\Services\PaymentService;
use Tests\TestCase;

/**
 * Every hotel page renders for an admin, with and without optional data.
 */
class HotelPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_opens_every_hotel_page(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $client = Client::factory()->withDefaultRoles()->create();
        $admin = User::factory()->for($client)->withRole('admin')->create();
        $room = Room::factory()->for($client)->create(['youtube_videos' => ['dQw4w9WgXcQ'], 'notes' => 'Sea view']);
        app(FileUploadService::class)->attach($room, UploadedFile::fake()->image('bed.jpg'), $room->mediaDirectory());
        app(FileUploadService::class)->attach($room, UploadedFile::fake()->create('tour.mp4', 10, 'video/mp4'), $room->mediaDirectory());
        $boarder = Boarder::factory()->for($client)->withNationalId()->blacklisted()->create();
        app(FileUploadService::class)->attach($boarder, UploadedFile::fake()->create('nid.pdf', 10, 'application/pdf'), $boarder->documentDirectory(), 'local');
        $emptyBoarder = Boarder::factory()->for($client)->create(['gender' => null, 'occupation' => null, 'present_address' => null]);
        $reserved = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['primary_boarder_id' => $boarder->id]);
        $inHouse = Booking::factory()->withRoom($room)->checkedIn()->openStay()->create();
        $cancelled = Booking::factory()->withRoom(Room::factory()->for($client)->create())->cancelled()->create();
        $sheet = Item::factory()->for($client)->returnable(10)->create(['reorder_level' => 20]);
        $tea = Item::factory()->for($client)->create();
        $charges = app(ChargeService::class);
        $charges->addItem($inHouse, $sheet, ['quantity' => '2']);
        $charges->void($charges->addItem($inHouse, $tea, ['quantity' => '1']), 'Wrong guest');
        $charges->addManual($inHouse, ['type' => ChargeType::LateCheckOut, 'description' => 'Late', 'quantity' => '1', 'unit_price' => '500']);
        $inHouse->forceFill(['vat_percent' => 15, 'service_charge_percent' => 10, 'discount' => 100])->save();
        $payment = app(PaymentService::class)->record($inHouse, PaymentType::Deposit, '1000', PaymentMethod::Cash);
        $interim = app(InvoiceService::class)->interim($inHouse);

        $pages = [
            route('admin.hotel.settings.edit'),
            route('admin.hotel.room-types.index'),
            route('admin.hotel.room-types.create'),
            route('admin.hotel.room-types.edit', $room->roomType),
            route('admin.hotel.rooms.index'),
            route('admin.hotel.rooms.create'),
            route('admin.hotel.rooms.show', $room),
            route('admin.hotel.rooms.edit', $room),
            route('admin.hotel.boarders.index'),
            route('admin.hotel.boarders.create'),
            route('admin.hotel.boarders.show', $boarder),
            route('admin.hotel.boarders.edit', $boarder),
            route('admin.hotel.boarders.show', $emptyBoarder),
            route('admin.hotel.board'),
            route('admin.hotel.availability'),
            route('admin.hotel.bookings.index'),
            route('admin.hotel.bookings.index', ['view' => 'in_house']),
            route('admin.hotel.bookings.create'),
            route('admin.hotel.bookings.show', $reserved),
            route('admin.hotel.bookings.show', $inHouse),
            route('admin.hotel.bookings.show', $cancelled),
            route('admin.hotel.bookings.edit', $inHouse),
            route('admin.hotel.items.index'),
            route('admin.hotel.items.index', ['stock' => 'low']),
            route('admin.hotel.items.create'),
            route('admin.hotel.items.edit', $sheet),
            route('admin.hotel.item-categories.index'),
            route('admin.hotel.item-categories.create'),
            route('admin.hotel.item-categories.edit', $sheet->category),
            route('admin.hotel.stock.index'),
            route('admin.hotel.stock.index', ['item' => $sheet->id]),
            route('admin.hotel.bookings.check-out', $inHouse),
            route('admin.hotel.payments.index'),
            route('admin.hotel.payments.receipt', $payment),
            route('admin.hotel.invoices.index'),
            route('admin.hotel.invoices.show', $interim),
            route('admin.hotel.dashboard'),
            route('admin.hotel.reports.show', 'occupancy'),
            route('admin.hotel.reports.show', 'income'),
            route('admin.hotel.reports.show', ['income', 'group' => 'month']),
            route('admin.hotel.reports.show', 'dues'),
            route('admin.hotel.reports.show', 'item_sales'),
            route('admin.hotel.reports.show', 'stock'),
            route('admin.hotel.reports.show', 'cash_book'),
            route('admin.hotel.sms-templates.index'),
            route('admin.hotel.sms-logs.index'),
        ];

        foreach ($pages as $page) {
            $this->actingAs($admin)->get($page)->assertOk();
        }
    }
}
