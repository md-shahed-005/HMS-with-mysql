<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Role;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'totalUsers' => User::count(),
            'activeUsers' => User::where('is_active', true)->count(),
            'rolesCount' => Role::query()->inClientContext()->count(),
            'recentActivity' => Activity::with('causer')->latest()->limit(8)->get(),
        ]);
    }
}
