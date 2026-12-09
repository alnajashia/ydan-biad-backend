<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Domain\Entities\DistrictEntity;
use App\Features\Locations\Domain\Repositories\DistrictRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListDistrictsUseCase
{
    public function __construct(
        private readonly DistrictRepositoryInterface $districts,
    ) {}

    /**
     * @return LengthAwarePaginator<int, DistrictEntity>
     */
    public function execute(int $perPage = 15, ?int $cityId = null): LengthAwarePaginator
    {
        return $this->districts->paginate($perPage, $cityId);
    }
}
