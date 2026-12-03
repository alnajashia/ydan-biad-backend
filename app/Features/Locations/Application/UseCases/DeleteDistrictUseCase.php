<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Domain\Repositories\DistrictRepositoryInterface;

class DeleteDistrictUseCase
{
    public function __construct(
        private readonly DistrictRepositoryInterface $districts,
    ) {}

    public function execute(int $districtId): bool
    {
        return $this->districts->delete($districtId);
    }
}
