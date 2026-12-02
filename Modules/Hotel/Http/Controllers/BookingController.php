<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Enums\BookingSource;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\ChargeType;
use Modules\Hotel\Enums\PaymentMethod;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Http\Requests\StoreBookingRequest;
use Modules\Hotel\Http\Requests\UpdateBookingRequest;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Services\AvailabilityService;
use Modules\Hotel\Services\BookingService;
use Modules\Hotel\Services\FolioCalculator;
use Modules\Hotel\Services\PaymentService;
use Modules\Hotel\Services\StayCalculator;
use Modules\Hotel\Support\Money;

/**
 * Bookings are limited to the current client by the BelongsToClient global
 * scope, so a bound {booking} of another client answers 404.
 */
class BookingController extends Controller
{
    /** List tabs: name => what the tab shows. */
    public const VIEWS = ['all', 'in_house', 'arrivals', 'departures', 'reserved'];

    public function __construct(
        private ClientContext $context,
        private BookingService $bookings,
        private AvailabilityService $availability,
        private StayCalculator $stay,
        private PaymentService $payments,
        private FolioCalculator $folio,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('bookings.view');

        $view = in_array($request->input('view'), self::VIEWS, true) ? $request->input('view') : 'all';
        $today = $this->today();
        $status = BookingStatus::tryFrom((string) $request->input('status'));

        $bookings = Booking::query()
            ->with(['primaryBoarder', 'client', 'activeBookingRooms.room'])
            ->search($request->input('q'))
            ->when($view === 'in_house', fn ($query) => $query->where('status', BookingStatus::CheckedIn))
            ->when($view === 'reserved', fn ($query) => $query->where('status', BookingStatus::Reserved))
            ->when($view === 'arrivals', fn ($query) => $query->where('status', BookingStatus::Reserved)->whereDate('check_in_date', $today))
            ->when($view === 'departures', fn ($query) => $query->where('status', BookingStatus::CheckedIn)->whereDate('check_out_date', $today))
            ->when($status, fn ($query, BookingStatus $status) => $query->where('status', $status))
            ->latest('check_in_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('hotel::bookings.index', [
            'bookings' => $bookings,
            'view' => $view,
            'statuses' => BookingStatus::cases(),
            'showClientColumn' => $this->context->isViewingAll(),
        ]);
    }

    /** Pick dates, then a free room list for those dates, then the boarder. */
    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('bookings.create');

        if ($this->context->isViewingAll()) {
            return redirect()->route('admin.hotel.bookings.index')->with('error', __('admin.select_client_first'));
        }

        $today = $this->today();
        $checkIn = $this->dateInput($request, 'check_in_date') ?? $today;
        $checkOut = $this->dateInput($request, 'check_out_date');

        if ($checkIn->lessThan($today)) {
            $checkIn = $today;
        }

        if ($checkOut !== null && ! $checkOut->greaterThan($checkIn)) {
            $checkOut = null;
        }

        return view('hotel::bookings.create', [
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'today' => $today,
            'freeRooms' => $this->availability->freeRooms($checkIn, $checkOut),
            'preselectedRoomIds' => array_map('intval', (array) $request->input('room_ids', [])),
            'sources' => BookingSource::cases(),
            'currency' => HotelSetting::currencySymbolFor($this->context->scopedClientId()),
            'defaultDeposit' => HotelSetting::forClient($this->context->scopedClientId())->default_security_deposit,
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        Gate::authorize('bookings.create');
        abort_if($this->context->isViewingAll(), 422, __('admin.select_client_first'));

        if ($request->boolean('check_in_now')) {
            Gate::authorize('bookings.checkin');
        }

        $clientId = $this->context->scopedClientId();
        $upfront = $request->upfrontMoney();

        if (Money::compare(Money::add($upfront['deposit'], $upfront['advance']), '0') > 0) {
            Gate::authorize('payments.create');
        }

        // one transaction, so a quick-added boarder or a payment is not left behind when a room is taken
        $booking = DB::transaction(function () use ($request, $clientId, $upfront) {
            $booking = $this->bookings->create($clientId, $request->boarder(), $request->bookingData(), $request->user());
            $this->payments->takeUpfront($booking, $upfront['deposit'], $upfront['advance'], $request->user());

            return $booking;
        });

        return redirect()->route('admin.hotel.bookings.show', $booking)->with('status', __('hotel::hotel.booking_saved', ['number' => $booking->booking_no]));
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('bookings.view');

        $booking->load([
            'primaryBoarder', 'creator',
            'bookingRooms.room.roomType',
            'bookingRooms.occupants.boarder',
            'charges.item', 'charges.boarder', 'charges.bookingRoom.room', 'charges.creator',
            'payments.receiver', 'invoices',
        ]);
        $today = $this->stay->today($booking->client_id);
        $firstActiveSpan = $booking->bookingRooms->whereNull('released_at')->first();
        $folio = $this->folio->calculate($booking);

        return view('hotel::bookings.show', [
            'booking' => $booking,
            'folio' => $folio,
            'paymentTypes' => PaymentType::manual(),
            'paymentMethods' => PaymentMethod::enabled(),
            'defaultDeposit' => HotelSetting::forClient($booking->client_id)->default_security_deposit,
            'items' => Item::query()->where('client_id', $booking->client_id)->where('is_active', true)->with('category')->orderBy('name')->get(),
            'manualChargeTypes' => ChargeType::manual(),
            'chargesTotal' => $folio->chargesTotal,
            'halfDayRent' => $firstActiveSpan ? Money::multiply($firstActiveSpan->daily_rate, '0.5') : '0.00',
            'today' => $today,
            'stay' => $this->stay,
            'currency' => HotelSetting::currencySymbolFor($booking->client_id),
            'transferRooms' => $booking->status->holdsRooms()
                ? $this->availability->freeRooms($today->max($booking->check_in_date), $booking->check_out_date)
                : collect(),
            'blacklistedOccupants' => $booking->bookingRooms->flatMap->occupants
                ->filter(fn ($occupant) => $occupant->end_date === null && $occupant->boarder?->is_blacklisted),
        ]);
    }

    public function edit(Booking $booking): View
    {
        Gate::authorize('bookings.update');

        return view('hotel::bookings.edit', ['booking' => $booking, 'sources' => BookingSource::cases()]);
    }

    public function update(UpdateBookingRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('bookings.update');

        DB::transaction(function () use ($request, $booking) {
            $this->bookings->changeDates($booking, $request->checkInDate(), $request->checkOutDate());
            $booking->refresh()->update($request->safe()->only(['source', 'notes']));
        });

        return redirect()->route('admin.hotel.bookings.show', $booking)->with('status', __('admin.saved'));
    }

    private function today(): CarbonImmutable
    {
        $clientId = $this->context->scopedClientId();

        return $clientId ? $this->stay->today($clientId) : CarbonImmutable::today();
    }

    private function dateInput(Request $request, string $key): ?CarbonImmutable
    {
        $value = $request->input($key);

        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? CarbonImmutable::parse($value) : null;
    }
}
