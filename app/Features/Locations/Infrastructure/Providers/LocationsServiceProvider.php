<?php

namespace App\Features\Locations\Infrastructure\Providers;

use App\Features\Locations\Domain\Repositories\BranchRepositoryInterface;
use App\Features\Locations\Domain\Repositories\CityRepositoryInterface;
use App\Features\Locations\Domain\Repositories\DistrictRepositoryInterface;
use App\Features\Locations\Domain\Repositories\ShippingPriceRepositoryInterface;
use App\Features\Locations\Infrastructure\Persistence\Repositories\EloquentBranchRepository;
use App\Features\Locations\Infrastructure\Persistence\Repositories\EloquentCityRepository;
use App\Features\Locations\Infrastructure\Persistence\Repositories\EloquentDistrictRepository;
use App\Features\Locations\Infrastructure\Persistence\Repositories\EloquentShippingPriceRepository;
use Illuminate\Support\ServiceProvider;

class LocationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BranchRepositoryInterface::class, EloquentBranchRepository::class);
        $this->app->bind(CityRepositoryInterface::class, EloquentCityRepository::class);
        $this->app->bind(DistrictRepositoryInterface::class, EloquentDistrictRepository::class);
        $this->app->bind(ShippingPriceRepositoryInterface::class, EloquentShippingPriceRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
