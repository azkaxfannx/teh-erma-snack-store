<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Settings;
use App\View\Composers\ShopLayoutComposer;
use Illuminate\Support\Facades\View;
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
        View::composer(['components.layouts.shop', 'livewire.shop.*', 'shop.*'], ShopLayoutComposer::class);

        // menu, favorit, dan footer di-cache 10 menit; perubahan dari panel langsung membuang cache-nya
        foreach ([Product::class, Category::class, Page::class] as $model) {
            $model::saved(fn () => ShopLayoutComposer::forget());
            $model::deleted(fn () => ShopLayoutComposer::forget());
        }
        Setting::saved(function (): void {
            Settings::flush();
            ShopLayoutComposer::forget();
        });
    }
}
