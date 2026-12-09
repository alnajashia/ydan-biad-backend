<?php

namespace App\Features\Fleet\Application\UseCases;

use App\Features\Fleet\Domain\Entities\DriverSummaryEntity;
use App\Features\Fleet\Domain\Repositories\DriverRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListDriversUseCase
{
    public function __construct(
        private readonly DriverRepositoryInterface $drivers,
    ) {}

    /**
     * @return LengthAwarePaginator<int, DriverSummaryEntity>
     */
    public function execute(int $perPage = 15): LengthAwarePaginator
    {
        return $this->drivers->paginateDrivers($perPage);
    }
}
