<?php

namespace App\Providers;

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
        // Older MySQL/MariaDB limit index keys to 1000 bytes.
        // 191 characters x 4 bytes (utf8mb4) = 764 bytes, which fits.
        Schema::defaultStringLength(191);
    }
}