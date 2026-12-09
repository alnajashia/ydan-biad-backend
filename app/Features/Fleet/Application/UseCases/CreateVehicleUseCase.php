<?php

namespace App\Features\Fleet\Application\UseCases;

use App\Features\Fleet\Application\DTOs\CreateVehicleDTO;
use App\Features\Fleet\Domain\Entities\VehicleEntity;
use App\Features\Fleet\Domain\Repositories\VehicleRepositoryInterface;

class CreateVehicleUseCase
{
    public function __construct(
        private readonly VehicleRepositoryInterface $vehicles,
    ) {}

    public function execute(CreateVehicleDTO $dto): VehicleEntity
    {
        return $this->vehicles->create($dto->toPersistenceArray());
    }
}
