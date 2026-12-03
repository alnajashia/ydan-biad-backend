<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Application\DTOs\UpdateDistrictDTO;
use App\Features\Locations\Domain\Entities\DistrictEntity;
use App\Features\Locations\Domain\Repositories\DistrictRepositoryInterface;

class UpdateDistrictUseCase
{
    public function __construct(
        private readonly DistrictRepositoryInterface $districts,
    ) {}

    public function execute(int $districtId, UpdateDistrictDTO $dto): DistrictEntity
    {
        return $this->districts->update($districtId, $dto->toPersistenceArray());
    }
}
