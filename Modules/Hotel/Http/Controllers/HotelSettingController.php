<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Http\Requests\HotelSettingRequest;
use Modules\Hotel\Models\HotelSetting;

/**
 * Each client's hotel settings (billing day, VAT, service charge, deposit ...).
 * A super user edits the client selected in the client switcher.
 */
class HotelSettingController extends Controller
{
    public function __construct(private ClientContext $context) {}

    public function edit(): View|RedirectResponse
    {
        Gate::authorize('hotel_settings.manage');

        if ($this->context->isViewingAll()) {
            return redirect()->route('admin.dashboard')->with('error', __('admin.select_client_first'));
        }

        return view('hotel::settings.edit', [
            'setting' => HotelSetting::forClient($this->context->viewingClient()),
        ]);
    }

    public function update(HotelSettingRequest $request): RedirectResponse
    {
        Gate::authorize('hotel_settings.manage');
        abort_if($this->context->isViewingAll(), 422, __('admin.select_client_first'));

        HotelSetting::forClient($this->context->viewingClient())->update($request->settingAttributes());

        return back()->with('status', __('admin.saved'));
    }
}
