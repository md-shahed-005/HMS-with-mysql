<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use App\Services\ClientProvisioner;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Hotel\Enums\PaymentMethod;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Enums\SmsEvent;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Models\SmsLog;
use Modules\Hotel\Models\SmsTemplate;
use Modules\Hotel\Services\HotelProvisioner;
use Modules\Hotel\Services\PaymentService;
use Modules\Hotel\Services\Sms\SmsGateway;
use Modules\Hotel\Services\Sms\SmsResult;
use Tests\TestCase;

class SmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-12 08:00:00', 'UTC'));
    }

    private function userOf(Client $client, string $role = 'receptionist'): User
    {
        return User::factory()->for($client)->withRole($role)->create();
    }

    /** A client with SMS switched on (log driver) and its default templates. */
    private function clientWithSms(): Client
    {
        $client = Client::factory()->withDefaultRoles()->create(['name' => 'Sea View']);
        app(HotelProvisioner::class)->provision($client);
        HotelSetting::forClient($client)->update(['sms_enabled' => true, 'sms_driver' => 'log']);

        return $client;
    }

    /** @return Collection<int, SmsLog> */
    private function logs(): Collection
    {
        return SmsLog::query()->withoutGlobalScopes()->orderBy('id')->get();
    }

    private function reserve(Client $client, Boarder $boarder): void
    {
        $this->actingAs($this->userOf($client))->post(route('admin.hotel.bookings.store'), [
            'check_in_date' => '2026-12-15', 'check_out_date' => '2026-12-17',
            'room_ids' => [Room::factory()->for($client)->create(['room_number' => '301'])->id],
            'boarder_id' => $boarder->id,
        ])->assertSessionHasNoErrors();
    }

    public function test_a_new_client_gets_a_template_for_every_event(): void
    {
        $client = app(ClientProvisioner::class)->create(['name' => 'Hill View'], ['name' => 'Owner', 'email' => 'owner@hill.test', 'password' => 'password123']);

        $events = SmsTemplate::query()->withoutGlobalScopes()->where('client_id', $client->id)->pluck('event')->map->value->sort()->values()->all();

        $this->assertSame(collect(SmsEvent::cases())->map->value->sort()->values()->all(), $events);
    }

    public function test_reservation_texts_the_boarder_with_the_details_filled_in(): void
    {
        $client = $this->clientWithSms();
        $boarder = Boarder::factory()->for($client)->create(['name' => 'Karim', 'phone' => '01712345678']);

        $this->reserve($client, $boarder);

        $log = $this->logs()->sole();
        $this->assertSame(SmsEvent::BookingConfirmed, $log->event);
        $this->assertSame('01712345678', $log->to);
        $this->assertSame(SmsLog::STATUS_SENT, $log->status);
        $this->assertSame('Dear Karim, your booking BK-2026-00001 at Sea View is confirmed for 15 Dec 2026. Room: 301.', $log->body);
        $this->assertSame(Booking::query()->withoutGlobalScopes()->sole()->id, $log->related_id);
    }

    public function test_nothing_is_sent_while_sms_is_off(): void
    {
        $client = $this->clientWithSms();
        HotelSetting::forClient($client)->update(['sms_enabled' => false]);

        $this->reserve($client, Boarder::factory()->for($client)->create());

        $this->assertCount(0, $this->logs());
    }

    public function test_nothing_is_sent_when_the_event_template_is_off(): void
    {
        $client = $this->clientWithSms();
        SmsTemplate::query()->withoutGlobalScopes()->where('client_id', $client->id)->where('event', SmsEvent::BookingConfirmed)->update(['is_active' => false]);

        $this->reserve($client, Boarder::factory()->for($client)->create());

        $this->assertCount(0, $this->logs());
    }

    public function test_payment_sms_tells_the_new_balance(): void
    {
        $client = $this->clientWithSms();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create(['daily_rate' => 1000]))
            ->checkedIn()->create(['check_in_date' => '2026-12-10', 'check_out_date' => '2026-12-13']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'payment', 'amount' => '1000'])
            ->assertSessionHasNoErrors();

        $log = $this->logs()->sole();
        $this->assertSame(SmsEvent::PaymentReceived, $log->event);
        $this->assertStringContainsString('Received ৳1,000.00', $log->body);
        $this->assertStringContainsString('Balance: ৳2,000.00', $log->body);
    }

    public function test_check_out_sends_one_thank_you_sms(): void
    {
        $client = $this->clientWithSms();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create(['daily_rate' => 1000]))
            ->checkedIn()->create(['check_in_date' => '2026-12-10', 'check_out_date' => '2026-12-14']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.check-out.store', $booking), ['payment' => '2000'])
            ->assertSessionHasNoErrors();

        $this->assertSame([SmsEvent::CheckedOut], $this->logs()->pluck('event')->all());
        $this->assertStringContainsString('Total bill: ৳2,000.00', $this->logs()->sole()->body);
    }

    public function test_a_gateway_error_is_logged_as_failed(): void
    {
        $failing = new class implements SmsGateway
        {
            public function send(string $to, string $message, HotelSetting $setting): SmsResult
            {
                return SmsResult::failed('Insufficient balance');
            }
        };
        $this->app->instance($failing::class, $failing);
        config(['hotel.sms_drivers.failing' => $failing::class]);
        $client = $this->clientWithSms();
        HotelSetting::forClient($client)->update(['sms_driver' => 'failing']);

        $this->reserve($client, Boarder::factory()->for($client)->create());

        $log = $this->logs()->sole();
        $this->assertSame(SmsLog::STATUS_FAILED, $log->status);
        $this->assertSame('Insufficient balance', $log->error);
    }

    // ---- due reminders -----------------------------------------------------

    public function test_due_reminders_go_to_guests_who_owe_money_at_most_every_few_days(): void
    {
        $client = $this->clientWithSms();
        $owing = Booking::factory()->withRoom(Room::factory()->for($client)->create(['daily_rate' => 1000]))->checkedIn()->openStay()->create(['check_in_date' => '2026-12-10']);
        $settled = Booking::factory()->withRoom(Room::factory()->for($client)->create(['daily_rate' => 1000]))->checkedIn()->openStay()->create(['check_in_date' => '2026-12-10']);
        app(PaymentService::class)->record($settled, PaymentType::Payment, '5000', PaymentMethod::Cash, notify: false);
        $quietClient = Client::factory()->create();
        Booking::factory()->withRoom(Room::factory()->for($quietClient)->create())->checkedIn()->openStay()->create(['check_in_date' => '2026-12-10']);

        $this->artisan('hotel:send-due-reminders')->expectsOutput('Due reminders queued: 1')->assertSuccessful();
        $this->artisan('hotel:send-due-reminders')->expectsOutput('Due reminders queued: 0')->assertSuccessful();

        $reminder = $this->logs()->sole();
        $this->assertSame($owing->id, $reminder->related_id);
        $this->assertStringContainsString('৳2,000.00 is due', $reminder->body);

        $this->travel(3)->days();
        $this->artisan('hotel:send-due-reminders')->expectsOutput('Due reminders queued: 1');
    }

    public function test_due_reminders_are_scheduled_daily(): void
    {
        $commands = collect(app(Schedule::class)->events())->map->command->filter()->implode(' ');

        $this->assertStringContainsString('hotel:send-due-reminders', $commands);
    }

    // ---- screens -------------------------------------------------------------

    public function test_admin_edits_a_template_in_bangla(): void
    {
        $client = $this->clientWithSms();
        $template = SmsTemplate::query()->withoutGlobalScopes()->where('client_id', $client->id)->where('event', SmsEvent::CheckedIn)->sole();

        $this->actingAs($this->userOf($client, 'admin'))
            ->put(route('admin.hotel.sms-templates.update', $template), ['body' => 'স্বাগতম {name}! আপনার রুম {room}।', 'is_active' => '1'])
            ->assertRedirect(route('admin.hotel.sms-templates.index'));

        $this->assertSame('স্বাগতম {name}! আপনার রুম {room}।', $template->fresh()->body);
    }

    public function test_manager_cannot_edit_templates(): void
    {
        $client = $this->clientWithSms();
        $template = SmsTemplate::query()->withoutGlobalScopes()->where('client_id', $client->id)->first();

        $this->actingAs($this->userOf($client, 'manager'))
            ->put(route('admin.hotel.sms-templates.update', $template), ['body' => 'Hijack'])
            ->assertForbidden();
    }

    public function test_template_of_another_client_is_not_found(): void
    {
        $client = $this->clientWithSms();
        $foreign = SmsTemplate::query()->withoutGlobalScopes()->where('client_id', $this->clientWithSms()->id)->first();

        $this->actingAs($this->userOf($client, 'admin'))
            ->put(route('admin.hotel.sms-templates.update', $foreign), ['body' => 'Hijack'])
            ->assertNotFound();
    }

    public function test_sms_api_key_is_stored_encrypted_and_kept_when_left_blank(): void
    {
        $client = $this->clientWithSms();
        $admin = $this->userOf($client, 'admin');
        $payload = [
            'day_change_time' => '12:00', 'currency_symbol' => '৳', 'vat_percent' => '15', 'service_charge_percent' => '10',
            'default_security_deposit' => '0', 'sms_enabled' => '1', 'sms_driver' => 'log', 'sms_sender_id' => 'SEAVIEW',
        ];

        $this->actingAs($admin)->put(route('admin.hotel.settings.update'), $payload + ['sms_api_key' => 'secret-key-123'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('admin.hotel.settings.update'), $payload + ['sms_api_key' => ''])->assertSessionHasNoErrors();

        $raw = DB::table('hotel_settings')->where('client_id', $client->id)->value('sms_credentials');
        $this->assertStringNotContainsString('secret-key-123', $raw);
        $this->assertSame(['api_key' => 'secret-key-123'], HotelSetting::forClient($client)->sms_credentials);
    }

    public function test_sms_pages_open(): void
    {
        $client = $this->clientWithSms();
        $this->reserve($client, Boarder::factory()->for($client)->create());
        $admin = $this->userOf($client, 'admin');
        $template = SmsTemplate::query()->withoutGlobalScopes()->where('client_id', $client->id)->first();

        $this->actingAs($admin)->get(route('admin.hotel.sms-templates.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.hotel.sms-templates.edit', $template))->assertOk();
        $this->actingAs($admin)->get(route('admin.hotel.sms-logs.index'))->assertOk()->assertSee('BK-2026-00001');
        $this->actingAs($admin)->get(route('admin.hotel.settings.edit'))->assertOk()->assertSee('SMS');
    }
}
