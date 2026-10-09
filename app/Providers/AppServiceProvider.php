<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // MySQL eski versiyonları için string uzunluğu ayarı
        Schema::defaultStringLength(191);

        Paginator::defaultView('vendor.pagination.app');
    }
}
