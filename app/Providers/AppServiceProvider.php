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
        Paginator::useBootstrapFive();

        // Eski MySQL / MariaDB: "Specified key was too long; max key length is 767 bytes" xatosining oldini oladi
        Schema::defaultStringLength(191);
    }
}
