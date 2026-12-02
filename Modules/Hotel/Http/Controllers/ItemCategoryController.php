<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Http\Requests\ItemCategoryRequest;
use Modules\Hotel\Models\ItemCategory;

/**
 * Inventory categories, scoped to the current client by BelongsToClient.
 */
class ItemCategoryController extends Controller
{
    public function __construct(private ClientContext $context) {}

    public function index(): View
    {
        Gate::authorize('inventory.view');

        return view('hotel::item-categories.index', [
            'categories' => ItemCategory::query()->with('client')->withCount('items')->orderBy('sort_order')->orderBy('name')->get(),
            'showClientColumn' => $this->context->isViewingAll(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        Gate::authorize('inventory.manage');

        if ($this->context->isViewingAll()) {
            return redirect()->route('admin.hotel.item-categories.index')->with('error', __('admin.select_client_first'));
        }

        return view('hotel::item-categories.form', ['category' => new ItemCategory]);
    }

    public function store(ItemCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('inventory.manage');
        abort_if($this->context->isViewingAll(), 422, __('admin.select_client_first'));

        ItemCategory::create(['name' => $request->validated('name'), 'sort_order' => $request->validated('sort_order') ?? 0]);

        return redirect()->route('admin.hotel.item-categories.index')->with('status', __('admin.saved'));
    }

    public function edit(ItemCategory $itemCategory): View
    {
        Gate::authorize('inventory.manage');

        return view('hotel::item-categories.form', ['category' => $itemCategory]);
    }

    public function update(ItemCategoryRequest $request, ItemCategory $itemCategory): RedirectResponse
    {
        Gate::authorize('inventory.manage');

        $itemCategory->update(['sort_order' => $request->validated('sort_order') ?? 0, 'name' => $request->validated('name')]);

        return redirect()->route('admin.hotel.item-categories.index')->with('status', __('admin.saved'));
    }

    public function destroy(ItemCategory $itemCategory): RedirectResponse
    {
        Gate::authorize('inventory.manage');

        if ($itemCategory->items()->exists()) {
            return back()->with('error', __('hotel::hotel.category_in_use'));
        }

        $itemCategory->delete();

        return back()->with('status', __('admin.deleted'));
    }
}
