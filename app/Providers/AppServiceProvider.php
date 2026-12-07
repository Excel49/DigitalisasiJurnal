<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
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
        if ($this->shouldForceHttps()) {
            URL::forceScheme('https');
        }
    }

    private function shouldForceHttps(): bool
    {
        $appUrl = (string) config('app.url', '');
        if (str_starts_with(strtolower($appUrl), 'https://')) {
            return true;
        }

        if (!$this->app->bound('request')) {
            return false;
        }

        /** @var Request $request */
        $request = $this->app->make('request');

        if ($request->isSecure()) {
            return true;
        }

        $forwardedProto = strtolower((string) $request->header('X-Forwarded-Proto', ''));
        if (str_contains($forwardedProto, 'https')) {
            return true;
        }

        $cfVisitor = strtolower((string) $request->header('CF-Visitor', ''));
        if (str_contains($cfVisitor, 'https')) {
            return true;
        }

        return strtolower((string) $request->server('HTTPS', '')) === 'on';
    }
}
