<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Http\Requests\RoomTypeRequest;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\RoomType;

/**
 * Room types are limited to the current client by the BelongsToClient global
 * scope, so a bound {room_type} of another client answers 404.
 */
class RoomTypeController extends Controller
{
    public function __construct(private ClientContext $context) {}

    public function index(Request $request): View
    {
        Gate::authorize('rooms.view');

        $roomTypes = RoomType::query()
            ->with('client')
            ->withCount('rooms')
            ->search($request->input('q'))
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->input('status') === 'active'))
            ->sortBy($request->input('sort', 'name'), $request->input('dir', 'asc'))
            ->paginate(15)
            ->withQueryString();

        return view('hotel::room-types.index', [
            'roomTypes' => $roomTypes,
            'currency' => HotelSetting::currencySymbolFor($this->context->scopedClientId()),
            'showClientColumn' => $this->context->isViewingAll(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        Gate::authorize('rooms.manage');

        if ($this->context->isViewingAll()) {
            return redirect()->route('admin.hotel.room-types.index')->with('error', __('admin.select_client_first'));
        }

        return view('hotel::room-types.form', ['roomType' => new RoomType]);
    }

    public function store(RoomTypeRequest $request): RedirectResponse
    {
        Gate::authorize('rooms.manage');
        abort_if($this->context->isViewingAll(), 422, __('admin.select_client_first'));

        RoomType::create($request->validated()); // client_id comes from the current client

        return redirect()->route('admin.hotel.room-types.index')->with('status', __('admin.saved'));
    }

    public function edit(RoomType $roomType): View
    {
        Gate::authorize('rooms.manage');

        return view('hotel::room-types.form', ['roomType' => $roomType]);
    }

    public function update(RoomTypeRequest $request, RoomType $roomType): RedirectResponse
    {
        Gate::authorize('rooms.manage');

        $roomType->update($request->validated());

        return redirect()->route('admin.hotel.room-types.index')->with('status', __('admin.saved'));
    }

    public function destroy(RoomType $roomType): RedirectResponse
    {
        Gate::authorize('rooms.manage');

        if ($roomType->rooms()->exists()) {
            return back()->with('error', __('hotel::hotel.room_type_in_use'));
        }

        $roomType->delete(); // soft delete

        return back()->with('status', __('admin.deleted'));
    }
}
