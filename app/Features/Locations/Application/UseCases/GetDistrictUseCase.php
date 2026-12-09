<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Domain\Entities\DistrictEntity;
use App\Features\Locations\Domain\Repositories\DistrictRepositoryInterface;

class GetDistrictUseCase
{
    public function __construct(
        private readonly DistrictRepositoryInterface $districts,
    ) {}

    public function execute(int $id): ?DistrictEntity
    {
        return $this->districts->findById($id);
    }
}
