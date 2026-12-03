<?php

namespace App\Features\Fleet\Application\UseCases;

use App\Features\Fleet\Application\DTOs\UpdateVehicleDTO;
use App\Features\Fleet\Domain\Entities\VehicleEntity;
use App\Features\Fleet\Domain\Repositories\VehicleRepositoryInterface;

class UpdateVehicleUseCase
{
    public function __construct(
        private readonly VehicleRepositoryInterface $vehicles,
    ) {}

    public function execute(int $vehicleId, UpdateVehicleDTO $dto): VehicleEntity
    {
        return $this->vehicles->update($vehicleId, $dto->toPersistenceArray());
    }
}
