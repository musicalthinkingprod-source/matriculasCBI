<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // demo: datos de prueba en la sesión · portal: base del portal y Google Drive
        $this->app->bind(\App\Contracts\FuenteMatricula::class, fn ($app) => config('matriculas.fuente') === 'portal'
            ? $app->make(\App\Services\FuentePortal::class)
            : $app->make(\App\Services\FuenteDemo::class));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
