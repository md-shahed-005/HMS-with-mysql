<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Http\Requests\SmsTemplateRequest;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\SmsTemplate;
use Modules\Hotel\Services\HotelProvisioner;
use Modules\Hotel\Services\Sms\TemplateRenderer;

/** Each client's SMS texts, one per event. {sms_template} is scoped to the client. */
class SmsTemplateController extends Controller
{
    public function __construct(private ClientContext $context, private TemplateRenderer $renderer) {}

    public function index(HotelProvisioner $provisioner): View|RedirectResponse
    {
        Gate::authorize('hotel_settings.manage');

        if ($this->context->isViewingAll()) {
            return redirect()->route('admin.dashboard')->with('error', __('admin.select_client_first'));
        }

        // a client created before SMS existed gets its templates on first visit
        $provisioner->provision($this->context->viewingClient());

        return view('hotel::sms-templates.index', [
            'templates' => SmsTemplate::query()->orderBy('id')->get(),
            'setting' => HotelSetting::forClient($this->context->scopedClientId()),
            'renderer' => $this->renderer,
        ]);
    }

    public function edit(SmsTemplate $smsTemplate): View
    {
        Gate::authorize('hotel_settings.manage');

        return view('hotel::sms-templates.edit', ['template' => $smsTemplate]);
    }

    public function update(SmsTemplateRequest $request, SmsTemplate $smsTemplate): RedirectResponse
    {
        Gate::authorize('hotel_settings.manage');

        $smsTemplate->update($request->validated());

        return redirect()->route('admin.hotel.sms-templates.index')->with('status', __('admin.saved'));
    }
}
