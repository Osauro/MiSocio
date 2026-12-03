<?php

namespace App\Providers;

use App\Services\DsPrinterService;
use App\Services\EscposPrinterService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DsPrinterService::class, function () {
            return new DsPrinterService();
        });

        $this->app->singleton(EscposPrinterService::class, function () {
            return new EscposPrinterService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        date_default_timezone_set(config('app.timezone', 'America/La_Paz'));
        \Carbon\Carbon::setLocale(config('app.locale', 'es'));
        mb_internal_encoding('UTF-8');
        mb_http_output('UTF-8');
    }
}
