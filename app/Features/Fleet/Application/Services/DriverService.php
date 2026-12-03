<?php

namespace App\Features\Fleet\Application\Services;

use App\Features\Fleet\Application\UseCases\ListDriversUseCase;
use App\Features\Fleet\Domain\Entities\DriverSummaryEntity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DriverService
{
    public function __construct(
        private readonly ListDriversUseCase $listDrivers,
    ) {}

    /**
     * @return LengthAwarePaginator<int, DriverSummaryEntity>
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->listDrivers->execute($perPage);
    }
}
