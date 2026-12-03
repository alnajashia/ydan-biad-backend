<?php

namespace App\Features\Employees\Infrastructure\Providers;

use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use App\Features\Employees\Infrastructure\Persistence\Repositories\EloquentEmployeeRepository;
use Illuminate\Support\ServiceProvider;

class EmployeesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EmployeeRepositoryInterface::class, EloquentEmployeeRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
