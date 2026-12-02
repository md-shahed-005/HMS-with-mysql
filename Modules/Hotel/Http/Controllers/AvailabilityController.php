<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Services\AvailabilityService;
use Modules\Hotel\Services\StayCalculator;

/** Free-room search for a date span (check-out optional = open stay). */
class AvailabilityController extends Controller
{
    public function __invoke(Request $request, ClientContext $context, AvailabilityService $availability, StayCalculator $stay): View|RedirectResponse
    {
        Gate::authorize('bookings.view');

        if ($context->isViewingAll()) {
            return redirect()->route('admin.dashboard')->with('error', __('admin.select_client_first'));
        }

        $validated = $request->validate([
            'check_in_date' => ['nullable', 'date_format:Y-m-d'],
            'check_out_date' => ['nullable', 'date_format:Y-m-d', 'after:check_in_date'],
        ]);

        $today = $stay->today($context->scopedClientId());
        $checkIn = isset($validated['check_in_date']) ? CarbonImmutable::parse($validated['check_in_date']) : $today;
        $checkOut = isset($validated['check_out_date']) ? CarbonImmutable::parse($validated['check_out_date']) : null;

        return view('hotel::availability.index', [
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'freeRooms' => $availability->freeRooms($checkIn, $checkOut),
            'currency' => HotelSetting::currencySymbolFor($context->scopedClientId()),
        ]);
    }
}
