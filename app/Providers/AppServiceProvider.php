<?php

namespace App\Providers;

use App\Services\Peppol\AccessPoint\AccessPointClient;
use App\Services\Peppol\AccessPoint\HttpAccessPoint;
use App\Services\Peppol\AccessPoint\LoggingAccessPoint;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Resolve the PEPPOL Access Point implementation from config.
        $this->app->bind(AccessPointClient::class, function () {
            $config = config('peppol.access_point');

            return match ($config['driver'] ?? 'log') {
                'http'  => new HttpAccessPoint($config['base_url'] ?? '', $config['api_key'] ?? null, $config['provider'] ?? 'http'),
                default => new LoggingAccessPoint(),
            };
        });
    }

    public function boot(): void
    {
        //
    }
}
