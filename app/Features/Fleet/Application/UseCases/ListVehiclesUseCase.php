<?php

namespace App\Features\Fleet\Application\UseCases;

use App\Features\Fleet\Domain\Entities\VehicleEntity;
use App\Features\Fleet\Domain\Enums\VehicleStatus;
use App\Features\Fleet\Domain\Repositories\VehicleRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListVehiclesUseCase
{
    public function __construct(
        private readonly VehicleRepositoryInterface $vehicles,
    ) {}

    /**
     * @return LengthAwarePaginator<int, VehicleEntity>
     */
    public function execute(int $perPage = 15, ?int $userId = null, ?VehicleStatus $status = null): LengthAwarePaginator
    {
        return $this->vehicles->paginate($perPage, $userId, $status);
    }
}
