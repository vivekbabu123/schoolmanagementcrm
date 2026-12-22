<?php

namespace App\Providers;

use App\View\Composers\SidebarComposer;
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
        View::composer('layouts.app', SidebarComposer::class);

        // @module('fees') ... @endmodule - show only if the signed-in user's
        // institute has that module (plan + platform switch).
        \Illuminate\Support\Facades\Blade::if('module', fn (string $key) => \App\Support\Modules::allowedFor(auth()->user(), $key));
    }
}
