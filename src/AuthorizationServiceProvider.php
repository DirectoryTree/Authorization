<?php

namespace DirectoryTree\Authorization;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Laravel\Octane\Contracts\Client as OctaneClient;
use Laravel\Octane\Events\RequestReceived;
use Laravel\Octane\Events\TaskReceived;
use Laravel\Octane\Events\TickReceived;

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

        if (! $this->app->bound(OctaneClient::class)) {
            app(PermissionRegistrar::class)->register();

            return;
        }

        // Keep database permissions off the worker's Gate so deleted permissions
        // aren't carried over when the next request begins.
        $this->app->booted(function () {
            $this->app['events']->listen(
                [RequestReceived::class, TaskReceived::class, TickReceived::class],
                static function () {
                    Gate::swap(clone Gate::getFacadeRoot());

                    app(PermissionRegistrar::class)->register();
                }
            );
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
