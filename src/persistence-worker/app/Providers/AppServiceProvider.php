<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Contracts\Persistence\ObservableBulkPersistence;
use App\Services\Persistence\MySQLBulkPersistenceEngine;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
        $this->app->bind(ObservableBulkPersistence::class, MySQLBulkPersistenceEngine::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
