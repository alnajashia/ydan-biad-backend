<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Application\DTOs\CreateDistrictDTO;
use App\Features\Locations\Domain\Entities\DistrictEntity;
use App\Features\Locations\Domain\Repositories\DistrictRepositoryInterface;

class CreateDistrictUseCase
{
    public function __construct(
        private readonly DistrictRepositoryInterface $districts,
    ) {}

    public function execute(CreateDistrictDTO $dto): DistrictEntity
    {
        return $this->districts->create($dto->toPersistenceArray());
    }
}
