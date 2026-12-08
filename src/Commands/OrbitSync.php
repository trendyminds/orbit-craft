<?php

namespace Trendyminds\Orbit\Commands;

use CraftCms\Cms\Cms;
use CraftCms\Cms\Edition;
use CraftCms\Cms\Plugin\Contracts\PluginInterface;
use CraftCms\Cms\Support\Facades\Plugins;
use CraftCms\Cms\Support\Facades\Updates;
use CraftCms\Cms\Support\Url;
use CraftCms\Cms\Update\Data\Update;
use Illuminate\Console\Command;
use Illuminate\Support\Composer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrbitSync extends Command
{
    protected $signature = 'orbit:sync';

    protected $description = 'Sync application data to Orbit';

    public function handle(Composer $composer): int
    {
        if (! env('ORBIT_KEY')) {
            $this->error('ORBIT_KEY is not set.');

            return self::FAILURE;
        }

        // Fetches from Craft's update API when nothing is cached yet
        $updates = Updates::getUpdates();

        $latestVersions = collect($updates->plugins)
            ->mapWithKeys(fn (Update $update) => [
                $update->packageName => $update->latest()?->version,
            ]);

        $addons = collect(Plugins::getAllPlugins())
            ->map(fn (PluginInterface $plugin) => [
                'name' => $plugin->name,
                'package' => $plugin->packageName,
                'version' => $plugin->version,
                'latest_version' => $latestVersions->get($plugin->packageName),
            ])
            ->sortBy('name')
            ->prepend([
                'name' => 'Craft CMS',
                'package' => 'craftcms/cms',
                'version' => Cms::version(),
                'latest_version' => $updates->cms->latest()?->version,
            ])
            ->values()
            ->toArray();

        $data = [
            'url' => Url::siteUrl(),
            'admin_url' => Url::cpUrl(),
            'php_version' => PHP_VERSION,
            'composer_version' => $composer->getVersion() ?? 'N/A',
            'debug_mode' => (bool) config('app.debug'),
            'maintenance_mode' => $this->laravel->isDownForMaintenance(),
            'ray_enabled' => (bool) env('RAY_ENABLED'),
            'platform' => 'Laravel',
            'platform_version' => $this->laravel->version(),
            'cms' => 'Craft CMS',
            'cms_version' => Cms::version().' '.Edition::get()->name,
            'has_critical_updates' => $updates->hasCritical(),
            'static_caching' => null,
            'stache_watcher' => null,
            'addons' => $addons,
        ];

        try {
            Http::acceptJson()
                ->post('https://kamaji.trendyminds.com/api/transmit', [
                    'key' => env('ORBIT_KEY'),
                    ...$data,
                ])
                ->throw();

            $this->info('Data sent to Orbit.');
        } catch (Throwable $e) {
            $this->error('Failed to send data to Orbit.');
            Log::error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
