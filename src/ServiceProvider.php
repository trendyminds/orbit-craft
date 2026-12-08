<?php

namespace Trendyminds\Orbit;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use Trendyminds\Orbit\Commands\OrbitSync;

class ServiceProvider extends BaseServiceProvider
{
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            OrbitSync::class,
        ]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            if (env('ORBIT_KEY')) {
                $schedule->command('orbit:sync')->hourly()->onOneServer();
            }
        });
    }
}
