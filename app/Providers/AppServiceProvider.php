<?php

namespace App\Providers;

use App\Models\SearchLog;
use App\Policies\SearchLogPolicy;
use App\Services\Swapi\FilmsService;
use App\Services\Swapi\PeopleService;
use App\Services\Swapi\SwapiClient;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register SWAPI Client as a singleton
        $this->app->singleton(SwapiClient::class, function ($app) {
            return new SwapiClient();
        });

        // Register SWAPI Services
        $this->app->singleton(PeopleService::class, function ($app) {
            return new PeopleService($app->make(SwapiClient::class));
        });

        $this->app->singleton(FilmsService::class, function ($app) {
            return new FilmsService($app->make(SwapiClient::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register SearchLog policy
        Gate::policy(SearchLog::class, SearchLogPolicy::class);
    }
}
