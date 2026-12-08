<?php

namespace Trendyminds\Orbit;

use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use Trendyminds\Orbit\Commands\OrbitSync;

class ServiceProvider extends BaseServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                OrbitSync::class,
            ]);
        }
    }
}
