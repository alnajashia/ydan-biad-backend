<?php

namespace App\Features\Customers\Infrastructure\Providers;

use App\Features\Customers\Domain\Repositories\CustomerAddressRepositoryInterface;
use App\Features\Customers\Domain\Repositories\CustomerRepositoryInterface;
use App\Features\Customers\Infrastructure\Persistence\Repositories\EloquentCustomerAddressRepository;
use App\Features\Customers\Infrastructure\Persistence\Repositories\EloquentCustomerRepository;
use Illuminate\Support\ServiceProvider;

class CustomersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CustomerRepositoryInterface::class, EloquentCustomerRepository::class);
        $this->app->bind(CustomerAddressRepositoryInterface::class, EloquentCustomerAddressRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
