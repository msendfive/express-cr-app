<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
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
        // Administrator (ADM) selalu lolos pemeriksaan izin, termasuk izin yang baru ditambahkan.
        Gate::before(fn ($user) => $user->hasRole('ADM') ? true : null);
    }
}
