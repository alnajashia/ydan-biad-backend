<?php

namespace App\Features\Fleet\Infrastructure\Providers;

use App\Features\Fleet\Domain\Contracts\TripAssignmentCheckerInterface;
use App\Features\Fleet\Domain\Repositories\DriverRepositoryInterface;
use App\Features\Fleet\Domain\Repositories\VehicleRepositoryInterface;
use App\Features\Fleet\Infrastructure\Persistence\Repositories\EloquentDriverRepository;
use App\Features\Fleet\Infrastructure\Persistence\Repositories\EloquentVehicleRepository;
use App\Features\Fleet\Infrastructure\Services\NullTripAssignmentChecker;
use Illuminate\Support\ServiceProvider;

class FleetServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(VehicleRepositoryInterface::class, EloquentVehicleRepository::class);
        $this->app->bind(DriverRepositoryInterface::class, EloquentDriverRepository::class);

        // Phase-4 hook: the Trips feature will rebind this to a checker
        // backed by real trip assignments.
        $this->app->bind(TripAssignmentCheckerInterface::class, NullTripAssignmentChecker::class);
    }

    public function boot(): void
    {
        //
    }
}
