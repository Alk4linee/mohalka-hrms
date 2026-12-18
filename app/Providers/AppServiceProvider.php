<?php

namespace App\Providers;

use App\Support\Navigation;
use Illuminate\Support\Carbon;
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
        Carbon::setLocale(config('app.locale'));

        View::composer('components.sidebar', function ($view): void {
            $user = auth()->user();
            $view->with('menu', $user ? Navigation::for($user) : []);
        });
    }
}
