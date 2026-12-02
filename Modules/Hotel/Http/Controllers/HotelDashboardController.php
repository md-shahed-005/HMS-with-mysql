<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\RoomStatus;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Services\AvailabilityService;
use Modules\Hotel\Services\ReportService;
use Modules\Hotel\Services\StayCalculator;

/**
 * Today at a glance: rooms tonight, arrivals and departures, open stays,
 * money owed, cash taken today and items running low.
 */
class HotelDashboardController extends Controller
{
    public function __invoke(ClientContext $context, AvailabilityService $availability, StayCalculator $stay, ReportService $reports): View|RedirectResponse
    {
        Gate::authorize('bookings.view');

        if ($context->isViewingAll()) {
            return redirect()->route('admin.dashboard')->with('error', __('admin.select_client_first'));
        }

        $clientId = $context->scopedClientId();
        $today = $stay->today($clientId);
        $user = request()->user();

        $rooms = Room::query()->get(['id', 'status']);
        $spansTonight = $availability->spansOn($today, $rooms->pluck('id')->all());
        $occupied = $spansTonight->filter(fn ($span) => $span->booking->status === BookingStatus::CheckedIn)->count();
        $reserved = $spansTonight->count() - $occupied;
        $outOfUse = $rooms->filter(fn (Room $room) => $room->status !== RoomStatus::Active && ! $spansTonight->has($room->id))->count();

        $dues = $user->can('hotel_reports.view') ? $reports->dues($clientId) : null;

        return view('hotel::dashboard', [
            'today' => $today,
            'currency' => HotelSetting::currencySymbolFor($clientId),
            'roomCount' => $rooms->count(),
            'occupied' => $occupied,
            'reserved' => $reserved,
            'free' => $rooms->count() - $spansTonight->count() - $outOfUse,
            'outOfUse' => $outOfUse,
            'arrivals' => Booking::query()->with(['primaryBoarder', 'activeBookingRooms.room'])
                ->where('status', BookingStatus::Reserved)->whereDate('check_in_date', $today)->orderBy('id')->get(),
            'departures' => Booking::query()->with(['primaryBoarder', 'activeBookingRooms.room'])
                ->where('status', BookingStatus::CheckedIn)->whereDate('check_out_date', '<=', $today)->orderBy('check_out_date')->get(),
            'inHouseCount' => Booking::query()->where('status', BookingStatus::CheckedIn)->count(),
            'openStayCount' => Booking::query()->where('status', BookingStatus::CheckedIn)->whereNull('check_out_date')->count(),
            'duesTotal' => $dues ? ($dues->totals['balance'] ?? '0.00') : null,
            'duesCount' => $dues ? count($dues->rows) : null,
            'cashToday' => $user->can('payments.view') ? $reports->netCashOn($clientId, $today) : null,
            'lowStock' => $user->can('inventory.view') ? Item::query()->where('is_active', true)->lowOnStock()->orderBy('name')->limit(8)->get() : collect(),
        ]);
    }
}
