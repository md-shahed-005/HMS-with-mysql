<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Enums\RoomStatus;
use Modules\Hotel\Http\Requests\RoomRequest;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Models\RoomType;
use Modules\Hotel\Services\AttachmentManager;
use Modules\Hotel\Services\BookingService;

/**
 * Rooms are limited to the current client by the BelongsToClient global
 * scope, so a bound {room} of another client answers 404.
 */
class RoomController extends Controller
{
    public function __construct(private ClientContext $context, private AttachmentManager $media) {}

    public function index(Request $request): View
    {
        Gate::authorize('rooms.view');

        $rooms = Room::query()
            ->with(['roomType', 'client', 'images'])
            ->search($request->input('q'))
            ->when($request->filled('room_type'), fn ($query) => $query->where('room_type_id', $request->integer('room_type')))
            ->when(
                RoomStatus::tryFrom((string) $request->input('status')),
                fn ($query, RoomStatus $status) => $query->where('status', $status),
            )
            ->sortBy($request->input('sort', 'room_number'), $request->input('dir', 'asc'))
            ->paginate(20)
            ->withQueryString();

        return view('hotel::rooms.index', [
            'rooms' => $rooms,
            'roomTypes' => RoomType::query()->orderBy('name')->pluck('name', 'id'),
            'statuses' => RoomStatus::cases(),
            'currency' => HotelSetting::currencySymbolFor($this->context->scopedClientId()),
            'showClientColumn' => $this->context->isViewingAll(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        Gate::authorize('rooms.manage');

        if ($this->context->isViewingAll()) {
            return redirect()->route('admin.hotel.rooms.index')->with('error', __('admin.select_client_first'));
        }

        return view('hotel::rooms.form', $this->formData(new Room));
    }

    public function store(RoomRequest $request): RedirectResponse
    {
        Gate::authorize('rooms.manage');
        abort_if($this->context->isViewingAll(), 422, __('admin.select_client_first'));

        $room = Room::create($request->roomAttributes()); // client_id comes from the current client
        $this->media->sync($room, $request->uploadedMedia(), [], $room->mediaDirectory());

        return redirect()->route('admin.hotel.rooms.show', $room)->with('status', __('admin.saved'));
    }

    public function show(Room $room): View
    {
        Gate::authorize('rooms.view');

        $room->load(['roomType', 'images', 'videos']);

        return view('hotel::rooms.show', [
            'room' => $room,
            'currency' => HotelSetting::currencySymbolFor($room->client_id),
        ]);
    }

    public function edit(Room $room): View
    {
        Gate::authorize('rooms.manage');

        return view('hotel::rooms.form', $this->formData($room->load(['images', 'videos'])));
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        Gate::authorize('rooms.manage');

        $room->update($request->roomAttributes());
        $this->media->sync($room, $request->uploadedMedia(), $request->mediaToRemove(), $room->mediaDirectory());

        return redirect()->route('admin.hotel.rooms.show', $room)->with('status', __('admin.saved'));
    }

    public function destroy(Room $room, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('rooms.manage');

        if ($bookings->roomHasCurrentOrFutureBookings($room)) {
            return back()->with('error', __('hotel::hotel.room_has_bookings'));
        }

        $room->delete(); // soft delete, so past bookings keep their room

        return back()->with('status', __('admin.deleted'));
    }

    /**
     * @return array{room: Room, roomTypes: Collection<int, RoomType>, statuses: list<RoomStatus>, features: list<string>}
     */
    private function formData(Room $room): array
    {
        $roomTypes = RoomType::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $room->room_type_id))
            ->when($room->exists, fn ($query) => $query->where('client_id', $room->client_id))
            ->orderBy('name')
            ->get(['id', 'name', 'default_capacity', 'default_daily_rate']);

        return [
            'room' => $room,
            'roomTypes' => $roomTypes,
            'statuses' => RoomStatus::cases(),
            'features' => config('hotel.room_features'),
        ];
    }
}
