<?php

use App\Features\Customers\Infrastructure\Providers\CustomersServiceProvider;
use App\Features\Employees\Infrastructure\Providers\EmployeesServiceProvider;
use App\Features\Fleet\Infrastructure\Providers\FleetServiceProvider;
use App\Features\Locations\Infrastructure\Providers\LocationsServiceProvider;
use App\Features\Users\Infrastructure\Providers\UsersServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    UsersServiceProvider::class,
    CustomersServiceProvider::class,
    EmployeesServiceProvider::class,
    LocationsServiceProvider::class,
    FleetServiceProvider::class,
];
