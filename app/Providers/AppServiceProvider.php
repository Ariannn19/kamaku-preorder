<?php

namespace App\Providers;

use App\Models\Order;
use App\Observers\OrderObserver;
use Illuminate\Support\Facades\URL;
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
        Order::observe(OrderObserver::class);

        if (
            ! $this->app->runningInConsole()
            && (
                str_contains(request()->getHost(), 'devtunnels.ms')
                || request()->header('x-forwarded-proto') === 'https'
            )
        ) {
            URL::forceScheme('https');
        }
    }
}