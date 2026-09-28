<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Dynamically detect and force root URL from incoming host/port (e.g. localhost:8989)
        $host = null;
        if (!empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
            $host = $_SERVER['HTTP_X_FORWARDED_HOST'];
        } elseif (!empty($_SERVER['HTTP_HOST'])) {
            $host = $_SERVER['HTTP_HOST'];
        }

        if ($host) {
            // Append X-Forwarded-Port if not already present
            if (!str_contains($host, ':') && !empty($_SERVER['HTTP_X_FORWARDED_PORT']) && !in_array($_SERVER['HTTP_X_FORWARDED_PORT'], ['80', '443'])) {
                $host .= ':' . $_SERVER['HTTP_X_FORWARDED_PORT'];
            }

            $isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
                || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
            $scheme = $isHttps ? 'https://' : 'http://';

            \Illuminate\Support\Facades\URL::forceRootUrl($scheme . $host);
        }
    }
}
