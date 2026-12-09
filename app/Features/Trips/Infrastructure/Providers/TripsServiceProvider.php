<?php

namespace App\Features\Trips\Infrastructure\Providers;

use App\Features\Fleet\Domain\Contracts\TripAssignmentCheckerInterface;
use App\Features\Trips\Domain\Repositories\TripRepositoryInterface;
use App\Features\Trips\Infrastructure\Persistence\Repositories\EloquentTripRepository;
use App\Features\Trips\Infrastructure\Services\TripsTripAssignmentChecker;
use Illuminate\Support\ServiceProvider;

class TripsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TripRepositoryInterface::class, EloquentTripRepository::class);

        // Replace the Fleet feature's no-op checker with the real one now
        // that trips exist. This provider is registered after the Fleet
        // provider, so this binding wins.
        $this->app->bind(TripAssignmentCheckerInterface::class, TripsTripAssignmentChecker::class);
    }

    public function boot(): void
    {
        //
    }
}
