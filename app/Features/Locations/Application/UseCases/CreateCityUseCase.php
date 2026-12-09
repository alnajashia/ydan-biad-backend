<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Application\DTOs\CreateCityDTO;
use App\Features\Locations\Domain\Entities\CityEntity;
use App\Features\Locations\Domain\Repositories\CityRepositoryInterface;

class CreateCityUseCase
{
    public function __construct(
        private readonly CityRepositoryInterface $cities,
    ) {}

    public function execute(CreateCityDTO $dto): CityEntity
    {
        return $this->cities->create($dto->toPersistenceArray());
    }
}
