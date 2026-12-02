<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\RoomStatus;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Services\AvailabilityService;
use Modules\Hotel\Services\StayCalculator;

/**
 * Every room on one date, grouped by block and floor: free, reserved,
 * occupied, or out of use (maintenance / inactive).
 */
class RoomBoardController extends Controller
{
    public const STATES = ['free', 'reserved', 'occupied', 'maintenance', 'inactive'];

    public function __invoke(Request $request, ClientContext $context, AvailabilityService $availability, StayCalculator $stay): View|RedirectResponse
    {
        Gate::authorize('rooms.view');

        if ($context->isViewingAll()) {
            return redirect()->route('admin.dashboard')->with('error', __('admin.select_client_first'));
        }

        $today = $stay->today($context->scopedClientId());
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('date')) === 1
            ? CarbonImmutable::parse($request->input('date'))
            : $today;

        $rooms = Room::query()->with('roomType')->orderBy('block')->orderBy('floor')->orderBy('room_number')->get();
        $spans = $availability->spansOn($date, $rooms->pluck('id')->all());

        $tiles = $rooms->map(function (Room $room) use ($spans) {
            $span = $spans->get($room->id);

            $state = match (true) {
                $span?->booking->status === BookingStatus::CheckedIn => 'occupied',
                $span !== null => 'reserved',
                $room->status === RoomStatus::Maintenance => 'maintenance',
                $room->status === RoomStatus::Inactive => 'inactive',
                default => 'free',
            };

            return ['room' => $room, 'span' => $span, 'state' => $state];
        });

        return view('hotel::board.index', [
            'date' => $date,
            'today' => $today,
            'groups' => $tiles->groupBy(fn (array $tile) => trim(($tile['room']->block ?? '').' · '.($tile['room']->floor ?? ''), ' ·')),
            'counts' => $tiles->countBy('state'),
        ]);
    }
}
