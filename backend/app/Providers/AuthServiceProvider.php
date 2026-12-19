<?php

namespace App\Providers;

use App\Models\Permission;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as BaseAuthServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class AuthServiceProvider extends BaseAuthServiceProvider
{
    protected $policies = [];

    public function boot(): void
    {
        $this->registerPolicies();

        // The admin panel is the only session-authenticated area of the app.
        Auth::shouldUse('admin');

        // Register one Gate per permission row. The database may not be reachable
        // or migrated yet (composer install, first deploy, `artisan migrate`), in
        // which case permissions simply aren't registered.
        try {
            if (! Schema::hasTable('permissions')) {
                return;
            }

            foreach (Permission::pluck('name') as $permission) {
                Gate::define($permission, fn ($user) => method_exists($user, 'hasPermission')
                    && $user->hasPermission($permission));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
