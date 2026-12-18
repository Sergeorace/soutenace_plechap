<?php

namespace App\Providers;

use App\Services\Notifications\LogSmsGateway;
use App\Services\Notifications\SmsGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Simulateurs de développement (§5) : SMS, paiement, push, stockage.
        // Remplacer par les implémentations réelles avant le pilote.
        $this->app->bind(SmsGateway::class, LogSmsGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
