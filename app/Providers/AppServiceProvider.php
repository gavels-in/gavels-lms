<?php

namespace App\Providers;

use App\Services\AdminBrandService;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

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
        View::composer('admin.dashboard', function ($view) {
            $user = auth()->user();
            $adminId = ($user && ($user->role ?? null) === 'admin') ? (int) ($user->id ?? 0) : 0;
            $brand = app(AdminBrandService::class)->getAdminBrand($adminId);
            $view->with('brandName', $brand['brand_name'] ?? null);
            $view->with('brandLogo', $brand['brand_logo'] ?? null);
        });

        View::composer('student.dashboard', function ($view) {
            $user = auth()->user();
            $adminId = ($user && ($user->role ?? null) === 'student') ? (int) ($user->admin_id ?? 0) : 0;
            $brand = app(AdminBrandService::class)->getAdminBrand($adminId);
            $view->with('brandName', $brand['brand_name'] ?? null);
            $view->with('brandLogo', $brand['brand_logo'] ?? null);
        });
    }
}
