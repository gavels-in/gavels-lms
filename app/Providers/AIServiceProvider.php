<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use App\Services\AIService;

class AIServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(AIService::class , function ($app) {
            return new AIService();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->mapAiRoutes();
    }

    /**
     * Define the "ai" routes for the application.
     */
    protected function mapAiRoutes(): void
    {
        Route::middleware('api')
            ->prefix('api')
            ->group(base_path('routes/ai.php'));
    }
}
