<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">{{ __('admin.dashboard') }}</h2></x-slot>

    <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach ([['admin.total_users', $totalUsers], ['admin.active_users', $activeUsers], ['admin.roles', $rolesCount]] as [$label, $value])
                <div class="bg-white shadow rounded p-6">
                    <div class="text-sm text-gray-500">{{ __($label) }}</div>
                    <div class="text-3xl font-bold">{{ $value }}</div>
                </div>
            @endforeach
        </div>

        @can('activity.view')
        <div class="bg-white shadow rounded p-6">
            <h3 class="font-semibold mb-3">{{ __('admin.recent_activity') }}</h3>
            <ul class="divide-y text-sm">
                @forelse ($recentActivity as $a)
                    <li class="py-2">
                        <strong>{{ $a->causer?->name ?? 'System' }}</strong> {{ $a->description }}
                        <span class="text-gray-400">· {{ $a->created_at->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="py-2 text-gray-400">{{ __('admin.nothing_yet') }}</li>
                @endforelse
            </ul>
        </div>
        @endcan
    </div>
</x-app-layout>