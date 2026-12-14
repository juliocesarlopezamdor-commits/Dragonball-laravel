<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Carbon::setLocale('es');
        Paginator::defaultView('vendor.pagination.dbz');
        Paginator::defaultSimpleView('vendor.pagination.dbz');
        Route::resourceVerbs(['create' => 'nuevo', 'edit' => 'editar']);
    }
}
