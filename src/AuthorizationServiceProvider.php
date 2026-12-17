<?php

namespace DirectoryTree\Authorization;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthorizationServiceProvider extends ServiceProvider
{
    /**
     * Register authorization permissions.
     *
     * @return void
     */
    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->registerMigrations();

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'authorization-migrations');
        }

        if (! Authorization::$registersInGate) {
            return;
        }

        // Keep the existing registration for Laravel 5, where early releases
        // ignore the return value of Gate::after().
        if (version_compare($this->app->version(), '6.0', '<')) {
            app(PermissionRegistrar::class)->register();

            return;
        }

        Gate::after(static function ($user, $ability, $result, $arguments) {
            if (! is_null($result) || Gate::has($ability)) {
                return;
            }

            if (isset($arguments[0]) && Gate::getPolicyFor($arguments[0])) {
                return;
            }

            return app(PermissionRegistrar::class)->check($user, $ability);
        });
    }

    /**
     * Register Authorization migration files.
     *
     * @return void
     */
    protected function registerMigrations()
    {
        if (Authorization::$runsMigrations) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }
    }
}
