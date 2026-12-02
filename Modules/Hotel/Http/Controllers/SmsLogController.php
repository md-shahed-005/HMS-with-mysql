<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Enums\SmsEvent;
use Modules\Hotel\Models\SmsLog;

/** Every SMS the module tried to send, newest first. */
class SmsLogController extends Controller
{
    public function __invoke(Request $request, ClientContext $context): View
    {
        Gate::authorize('hotel_settings.manage');

        $logs = SmsLog::query()
            ->with('client')
            ->when(SmsEvent::tryFrom((string) $request->input('event')), fn ($query, SmsEvent $event) => $query->where('event', $event))
            ->when(in_array($request->input('status'), [SmsLog::STATUS_QUEUED, SmsLog::STATUS_SENT, SmsLog::STATUS_FAILED], true), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('q'), fn ($query) => $query->where('to', 'like', '%'.$request->input('q').'%'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('hotel::sms-logs.index', [
            'logs' => $logs,
            'events' => SmsEvent::cases(),
            'showClientColumn' => $context->isViewingAll(),
        ]);
    }
}
