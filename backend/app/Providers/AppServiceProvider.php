<?php

namespace App\Providers;

use App\Play;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        TrustProxies::at(config('iteration.proxies', []));
        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        if ($this->app->isProduction() && ! $this->app->runningInConsole()) {
            if (config('app.debug') || ! config('app.key') || ! str_starts_with(config('app.url'), 'https://') || config('database.default') !== 'pgsql' || ! config('session.secure') || ! config('session.encrypt') || (config('studio.enabled') && ! Play::ready())) {
                throw new \RuntimeException('Invalid production configuration');
            }
        }
    }
}
