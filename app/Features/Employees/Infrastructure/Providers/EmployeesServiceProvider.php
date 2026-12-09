<?php

namespace App\Features\Employees\Infrastructure\Providers;

use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use App\Features\Employees\Domain\Repositories\JobRepositoryInterface;
use App\Features\Employees\Infrastructure\Persistence\Repositories\EloquentEmployeeRepository;
use App\Features\Employees\Infrastructure\Persistence\Repositories\EloquentJobRepository;
use Illuminate\Support\ServiceProvider;

class EmployeesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EmployeeRepositoryInterface::class, EloquentEmployeeRepository::class);
        $this->app->bind(JobRepositoryInterface::class, EloquentJobRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
