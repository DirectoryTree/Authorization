<?php

namespace DirectoryTree\Authorization;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Facade;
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

        // Register the permissions.
        if (Authorization::$registersInGate) {
            if ($this->app->bound(OctaneClient::class)) {
                $this->app->booted(function () {
                    $this->registerOctaneListeners();
                });
            } else {
                $this->app->make(PermissionRegistrar::class)->register();
            }
        }
    }

    /**
     * Load current permissions into the gate for each Octane operation.
     */
    protected function registerOctaneListeners(): void
    {
        $this->app['events']->listen(
            [RequestReceived::class, TaskReceived::class, TickReceived::class],
            static function ($event): void {
                $gate = clone $event->sandbox->make(Gate::class);
                $event->sandbox->instance(Gate::class, $gate);
                Facade::clearResolvedInstance(Gate::class);

                $event->sandbox->make(PermissionRegistrar::class)->register();
            }
        );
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
