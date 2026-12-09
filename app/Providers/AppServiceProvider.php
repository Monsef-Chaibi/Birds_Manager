<?php

namespace App\Providers;

use App\Models\Bird;
use App\Models\BreedingPair;
use App\Models\Cage;
use App\Models\Egg;
use App\Models\User;
use App\Observers\PlatformActivityObserver;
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
        Gate::define('access-admin', fn (User $user): bool => $user->is_active && $user->is_admin);

        foreach ([User::class, Bird::class, Cage::class, BreedingPair::class, Egg::class] as $model) {
            $model::observe(PlatformActivityObserver::class);
        }
    }
}
