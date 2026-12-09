<?php

namespace App\Features\Fleet\Domain\Repositories;

use App\Features\Fleet\Domain\Entities\DriverSummaryEntity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DriverRepositoryInterface
{
    /**
     * Paginate users holding the driver role, each with their vehicles.
     *
     * @return LengthAwarePaginator<int, DriverSummaryEntity>
     */
    public function paginateDrivers(int $perPage = 15): LengthAwarePaginator;
}
