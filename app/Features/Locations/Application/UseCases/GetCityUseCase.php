<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Domain\Entities\CityEntity;
use App\Features\Locations\Domain\Repositories\CityRepositoryInterface;

class GetCityUseCase
{
    public function __construct(
        private readonly CityRepositoryInterface $cities,
    ) {}

    public function execute(int $id): ?CityEntity
    {
        return $this->cities->findById($id);
    }
}
