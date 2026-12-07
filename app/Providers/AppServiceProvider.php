<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use App\Http\View\RenewalsComposer;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);

        // Contadores del módulo de renovaciones (menú y campana).
        View::composer(['partials.menu', 'layouts.admin'], RenewalsComposer::class);
        View::composer('admin.renewals._panel', RenewalsComposer::class . '@panel');

    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
        

    }
}
