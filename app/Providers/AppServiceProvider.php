<?php

namespace App\Providers;

use App\Models\Product;
use Illuminate\Pagination\Paginator;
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
        // Halaman bernomor memakai gaya Bootstrap 5 (sama dengan tampilan situs).
        Paginator::useBootstrapFive();

        // Data bersama untuk layout toko: menu kategori (header/footer/menu bawah) dan jumlah isi keranjang.
        View::composer('layouts.app', function ($view) {
            try {
                $menuCategories = Product::sortCategories(
                    Product::active()->orderBy('name')->get(['name', 'slug', 'category'])->groupBy('category')
                );
            } catch (\Throwable $e) {
                $menuCategories = collect();
            }

            $view->with('menuCategories', $menuCategories)
                ->with('cartCount', count(session('cart', [])));
        });
    }
}
