<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Application\DTOs\UpdateCityDTO;
use App\Features\Locations\Domain\Entities\CityEntity;
use App\Features\Locations\Domain\Repositories\CityRepositoryInterface;

class UpdateCityUseCase
{
    public function __construct(
        private readonly CityRepositoryInterface $cities,
    ) {}

    public function execute(int $cityId, UpdateCityDTO $dto): CityEntity
    {
        return $this->cities->update($cityId, $dto->toPersistenceArray());
    }
}
