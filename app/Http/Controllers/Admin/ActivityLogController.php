<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('activity.view');

        $logs = Activity::with(['causer', 'subject'])
            ->when($request->filled('log'), fn ($q) => $q->where('log_name', $request->input('log')))
            ->when($request->filled('q'), fn ($q) => $q->where('description', 'like', '%'.$request->input('q').'%'))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.activity.index', [
            'logs' => $logs,
            'logNames' => Activity::distinct()->pluck('log_name'),
        ]);
    }
}
