<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Enums\StockMovementType;
use Modules\Hotel\Http\Requests\StockMovementRequest;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\StockMovement;
use Modules\Hotel\Services\StockService;

/** The stock ledger and the stock-in / adjust / damage form. */
class StockMovementController extends Controller
{
    public function __construct(private ClientContext $context, private StockService $stock) {}

    public function index(Request $request): View
    {
        Gate::authorize('inventory.view');

        $movements = StockMovement::query()
            ->with(['item', 'creator', 'charge.booking'])
            ->when($request->filled('item'), fn ($query) => $query->where('item_id', $request->integer('item')))
            ->when(StockMovementType::tryFrom((string) $request->input('type')), fn ($query, StockMovementType $type) => $query->where('type', $type))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('hotel::stock.index', [
            'movements' => $movements,
            'trackedItems' => Item::query()->where('track_stock', true)->orderBy('name')->get(['id', 'name', 'unit', 'stock_qty']),
            'types' => StockMovementType::cases(),
            'manualTypes' => StockMovementType::manual(),
            'canRecord' => ! $this->context->isViewingAll(),
        ]);
    }

    public function store(StockMovementRequest $request): RedirectResponse
    {
        Gate::authorize('inventory.stock');
        abort_if($this->context->isViewingAll(), 422, __('admin.select_client_first'));

        $item = Item::query()->findOrFail($request->integer('item_id'));
        $type = $request->movementType();

        $this->stock->move(
            $item,
            $type,
            (string) $request->validated('quantity'),
            $request->user(),
            $request->validated('note'),
            $type === StockMovementType::Purchase && $request->filled('unit_cost') ? (string) $request->validated('unit_cost') : null,
        );

        return back()->with('status', __('hotel::hotel.stock_recorded', ['item' => $item->name]));
    }
}
