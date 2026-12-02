<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Enums\StockMovementType;
use Modules\Hotel\Http\Requests\ItemRequest;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\ItemCategory;
use Modules\Hotel\Services\StockService;
use Modules\Hotel\Support\Money;

/**
 * Inventory items, scoped to the current client by BelongsToClient.
 * Items that were ever used (stock movements or charges) are only deactivated.
 */
class ItemController extends Controller
{
    public function __construct(private ClientContext $context, private StockService $stock) {}

    public function index(Request $request): View
    {
        Gate::authorize('inventory.view');

        $items = Item::query()
            ->with(['category', 'client'])
            ->search($request->input('q'))
            ->when($request->filled('category'), fn ($query) => $query->where('item_category_id', $request->integer('category')))
            ->when($request->input('stock') === 'low', fn ($query) => $query->lowOnStock())
            ->when($request->input('status') === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->sortBy($request->input('sort', 'name'), $request->input('dir', 'asc'))
            ->paginate(25)
            ->withQueryString();

        return view('hotel::items.index', [
            'items' => $items,
            'categories' => ItemCategory::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id'),
            'lowStockCount' => Item::query()->where('is_active', true)->lowOnStock()->count(),
            'currency' => HotelSetting::currencySymbolFor($this->context->scopedClientId()),
            'showClientColumn' => $this->context->isViewingAll(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        Gate::authorize('inventory.manage');

        if ($this->context->isViewingAll()) {
            return redirect()->route('admin.hotel.items.index')->with('error', __('admin.select_client_first'));
        }

        return view('hotel::items.form', $this->formData(new Item));
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        Gate::authorize('inventory.manage');
        abort_if($this->context->isViewingAll(), 422, __('admin.select_client_first'));

        DB::transaction(function () use ($request) {
            $item = Item::create($request->itemAttributes()); // client_id comes from the current client
            $openingStock = (string) ($request->validated('opening_stock') ?? '0');

            if ($item->track_stock && Money::compare($openingStock, '0') > 0) {
                $this->stock->move($item, StockMovementType::Adjustment, $openingStock, $request->user(), __('hotel::hotel.opening_stock'));
            }
        });

        return redirect()->route('admin.hotel.items.index')->with('status', __('admin.saved'));
    }

    public function edit(Item $item): View
    {
        Gate::authorize('inventory.manage');

        return view('hotel::items.form', $this->formData($item));
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        Gate::authorize('inventory.manage');

        $item->update($request->itemAttributes());

        return redirect()->route('admin.hotel.items.index')->with('status', __('admin.saved'));
    }

    public function destroy(Item $item): RedirectResponse
    {
        Gate::authorize('inventory.manage');

        if ($item->movements()->exists() || DB::table('hotel_booking_charges')->where('item_id', $item->id)->exists()) {
            return back()->with('error', __('hotel::hotel.item_in_use'));
        }

        $item->delete();

        return back()->with('status', __('admin.deleted'));
    }

    /**
     * @return array{item: Item, categories: Collection<int, string>}
     */
    private function formData(Item $item): array
    {
        return [
            'item' => $item,
            'categories' => ItemCategory::query()
                ->when($item->exists, fn ($query) => $query->where('client_id', $item->client_id))
                ->orderBy('sort_order')->orderBy('name')
                ->pluck('name', 'id'),
        ];
    }
}
