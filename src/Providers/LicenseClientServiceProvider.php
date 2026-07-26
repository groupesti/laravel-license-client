<?php

declare(strict_types=1);

namespace LicenseClient\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\ServiceProvider;
use LicenseClient\Console\Commands\CheckLicenseCommand;
use LicenseClient\LicenseClient;
use LicenseClient\TokenVerifier;

final class LicenseClientServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/license-client.php', 'license-client');

        $this->app->singleton(LicenseClient::class, function (Application $app): LicenseClient {
            $config = (array) $app['config']->get('license-client', []);

            return new LicenseClient(
                $config,
                $app['cache']->store($config['cache']['store'] ?? null),
                $app->make(HttpFactory::class),
                new TokenVerifier($config),
            );
        });

        $this->app->alias(LicenseClient::class, 'license-client');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/license-client.php' => config_path('license-client.php'),
            ], 'license-client-config');

            $this->commands([
                CheckLicenseCommand::class,
            ]);
        }
    }
}
