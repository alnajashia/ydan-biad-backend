<?php

namespace App\Features\Fleet\Application\UseCases;

use App\Features\Fleet\Domain\Entities\VehicleEntity;
use App\Features\Fleet\Domain\Repositories\VehicleRepositoryInterface;

class GetVehicleUseCase
{
    public function __construct(
        private readonly VehicleRepositoryInterface $vehicles,
    ) {}

    public function execute(int $id): ?VehicleEntity
    {
        return $this->vehicles->findById($id);
    }

    /**
     * @return list<VehicleEntity>
     */
    public function byUserId(int $userId): array
    {
        return $this->vehicles->listByUserId($userId);
    }
}
