<?php

namespace App\Providers;

use App\Models\User;
use App\Services\ClientProvisioner;
use App\Support\ClientContext;
use App\Support\MenuRegistry;
use App\Support\ModulePermissions;
use App\Support\PermissionCatalog;
use App\View\Composers\ClientBrandingComposer;
use Illuminate\Auth\Events\Login;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MenuRegistry::class);
        $this->app->singleton(ModulePermissions::class);
        $this->app->scoped(ClientProvisioner::class);

        // one client context per request / queued job
        $this->app->scoped(ClientContext::class);
        $this->app->scoped(ClientBrandingComposer::class);
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        Gate::before(function (User $user, string $ability) {
            // platform permissions (clients, backups) never reach users outside the super client
            if (PermissionCatalog::isPlatformPermission($ability) && ! $user->belongsToSuperClient()) {
                return false;
            }

            // super-admin of the super client bypasses every permission check
            return $user->belongsToSuperClient() && $user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE) ? true : null;
        });

        View::composer(['layouts.app', 'layouts.navigation', 'admin.partials.menu'], ClientBrandingComposer::class);

        // audit login events
        Event::listen(Login::class, function (Login $event) {
            activity('auth')
                ->causedBy($event->user)
                ->withProperties(['ip' => request()->ip(), 'agent' => request()->userAgent()])
                ->log('Logged in');
        });
    }
}
