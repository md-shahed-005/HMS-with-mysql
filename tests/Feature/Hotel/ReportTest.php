<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Modules\Hotel\Enums\ChargeType;
use Modules\Hotel\Enums\PaymentMethod;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Services\ChargeService;
use Modules\Hotel\Services\PaymentService;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-12 08:00:00', 'UTC')); // 14:00 Dhaka, billing day 12 Dec
    }

    private function userOf(Client $client, string $role = 'manager'): User
    {
        return User::factory()->for($client)->withRole($role)->create();
    }

    /** In since the 10th, open stay, 1,000 a night. */
    private function inHouse(Client $client): Booking
    {
        return Booking::factory()->withRoom(Room::factory()->for($client)->create(['daily_rate' => 1000]))
            ->checkedIn()->openStay()->create(['check_in_date' => '2026-12-10']);
    }

    private function report(User $user, string $report, array $query = []): TestResponse
    {
        return $this->actingAs($user)->get(route('admin.hotel.reports.show', [$report] + $query));
    }

    public function test_occupancy_counts_rooms_in_use_each_night(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $this->inHouse($client);
        Room::factory()->for($client)->create();
        Booking::factory()->withRoom(Room::factory()->for($client)->maintenance()->create())->create(['check_in_date' => '2026-12-11']);

        $table = $this->report($this->userOf($client), 'occupancy', ['from' => '2026-12-09', 'to' => '2026-12-12'])->assertOk()->viewData('table');

        $this->assertSame([0, 1, 1, 1], array_column($table->rows, 'rooms_in_use'));
        $this->assertSame('50%', $table->rows[1]['occupancy']); // 1 of 2 active rooms
        $this->assertSame(3, $table->totals['rooms_in_use']);
    }

    public function test_income_adds_up_cash_by_day_and_leaves_out_deposit_used_for_the_bill(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);
        $payments = app(PaymentService::class);
        $payments->record($booking, PaymentType::Deposit, '2000', PaymentMethod::Cash);
        $payments->record($booking, PaymentType::Payment, '1500', PaymentMethod::Cash);
        $payments->record($booking, PaymentType::DepositAdjustment, '500', PaymentMethod::Cash);

        $table = $this->report($this->userOf($client), 'income', ['from' => '2026-12-12', 'to' => '2026-12-12'])->assertOk()->viewData('table');

        $this->assertSame([[
            'period' => '2026-12-12', 'bill_in' => '1500.00', 'refunds' => '0.00',
            'deposit_in' => '2000.00', 'deposit_out' => '0.00', 'net_cash' => '3500.00',
        ]], $table->rows);
    }

    public function test_dues_lists_only_bookings_that_still_owe_money(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $owing = $this->inHouse($client);
        $settled = $this->inHouse($client);
        app(PaymentService::class)->record($settled, PaymentType::Payment, '2000', PaymentMethod::Cash);
        $this->inHouse(Client::factory()->withDefaultRoles()->create());

        $table = $this->report($this->userOf($client), 'dues')->assertOk()->viewData('table');

        $this->assertSame([$owing->booking_no], array_column($table->rows, 'booking_no'));
        $this->assertSame('2000.00', $table->totals['balance']);
    }

    public function test_item_sales_group_by_item_and_skip_voided_lines(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);
        $tea = Item::factory()->for($client)->create(['name' => 'Tea', 'price' => 20]);
        $charges = app(ChargeService::class);
        $charges->addItem($booking, $tea, ['quantity' => '2']);
        $charges->addItem($booking, $tea, ['quantity' => '3']);
        $charges->void($charges->addItem($booking, $tea, ['quantity' => '10']), 'Mistake');
        $charges->addManual($booking, ['type' => ChargeType::LateCheckOut, 'description' => 'Late check-out', 'quantity' => '1', 'unit_price' => '500']);

        $table = $this->report($this->userOf($client), 'item_sales', ['from' => '2026-12-12', 'to' => '2026-12-12'])->assertOk()->viewData('table');

        $this->assertSame(['Late check-out', 'Tea'], array_column($table->rows, 'description'));
        $this->assertSame('5', $table->rows[1]['quantity']);
        $this->assertSame('100.00', $table->rows[1]['amount']);
        $this->assertSame('600.00', $table->totals['amount']);
    }

    public function test_cash_book_keeps_a_running_balance(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);
        $payments = app(PaymentService::class);
        $payments->record($booking, PaymentType::Payment, '3000', PaymentMethod::Cash);
        $payments->record($booking, PaymentType::Refund, '1000', PaymentMethod::Cash);

        $table = $this->report($this->userOf($client), 'cash_book', ['from' => '2026-12-12', 'to' => '2026-12-12'])->assertOk()->viewData('table');

        $this->assertSame(['3000.00', '2000.00'], array_column($table->rows, 'balance'));
        $this->assertSame('2000.00', $table->totals['balance']);
    }

    public function test_stock_report_shows_in_out_and_current_stock(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);
        $rice = Item::factory()->for($client)->tracked(10)->create(['name' => 'Rice', 'reorder_level' => 8]);
        app(ChargeService::class)->addItem($booking, $rice, ['quantity' => '3']);

        $table = $this->report($this->userOf($client), 'stock', ['from' => '2026-12-12', 'to' => '2026-12-12'])->assertOk()->viewData('table');

        $this->assertSame(['item' => 'Rice', 'out' => '3', 'stock' => '7'], array_intersect_key($table->rows[0], array_flip(['item', 'out', 'stock'])));
        $this->assertSame('Low stock', $table->rows[0]['low']);
    }

    public function test_report_downloads_as_excel_and_pdf(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $this->inHouse($client);
        $manager = $this->userOf($client);

        $this->report($manager, 'occupancy', ['from' => '2026-12-10', 'to' => '2026-12-12', 'format' => 'xlsx'])
            ->assertOk()
            ->assertDownload('occupancy-20261210-20261212.xlsx');

        $this->report($manager, 'dues', ['format' => 'pdf'])
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_unknown_report_is_not_found(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->report($this->userOf($client), 'salaries')->assertNotFound();
    }

    public function test_receptionist_cannot_see_reports(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->report($this->userOf($client, 'receptionist'), 'income')->assertForbidden();
    }

    public function test_dashboard_shows_tonight_arrivals_and_money(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $this->inHouse($client);
        Room::factory()->for($client)->create();
        $arriving = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-12']);

        $response = $this->actingAs($this->userOf($client))->get(route('admin.hotel.dashboard'))->assertOk()->assertSee($arriving->booking_no);

        $this->assertSame(1, $response->viewData('occupied'));
        $this->assertSame(1, $response->viewData('reserved'));
        $this->assertSame(1, $response->viewData('free'));
        $this->assertSame('2000.00', $response->viewData('duesTotal'));
    }

    public function test_receptionist_dashboard_hides_dues(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $response = $this->actingAs($this->userOf($client, 'receptionist'))->get(route('admin.hotel.dashboard'))->assertOk();

        $this->assertNull($response->viewData('duesTotal'));
    }

    public function test_boarder_and_booking_lists_export_to_excel(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $this->inHouse($client);
        $receptionist = $this->userOf($client, 'receptionist');

        $this->actingAs($receptionist)->get(route('admin.hotel.boarders.export'))->assertOk()->assertDownload('boarders.xlsx');
        $this->actingAs($receptionist)->get(route('admin.hotel.bookings.export'))->assertOk()->assertDownload('bookings.xlsx');
    }
}
