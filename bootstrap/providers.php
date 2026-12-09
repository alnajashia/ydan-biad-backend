<?php

use App\Features\Customers\Infrastructure\Providers\CustomersServiceProvider;
use App\Features\Employees\Infrastructure\Providers\EmployeesServiceProvider;
use App\Features\Fleet\Infrastructure\Providers\FleetServiceProvider;
use App\Features\Locations\Infrastructure\Providers\LocationsServiceProvider;
use App\Features\Reports\Infrastructure\Providers\ReportsServiceProvider;
use App\Features\Trips\Infrastructure\Providers\TripsServiceProvider;
use App\Features\Users\Infrastructure\Providers\UsersServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    UsersServiceProvider::class,
    CustomersServiceProvider::class,
    EmployeesServiceProvider::class,
    LocationsServiceProvider::class,
    FleetServiceProvider::class,
    // Registered after Fleet so its TripAssignmentCheckerInterface
    // binding (real trips-backed checker) replaces the phase-3 no-op.
    TripsServiceProvider::class,
    ReportsServiceProvider::class,
];
