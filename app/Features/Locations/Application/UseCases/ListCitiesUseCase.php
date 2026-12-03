<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Domain\Entities\CityEntity;
use App\Features\Locations\Domain\Repositories\CityRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListCitiesUseCase
{
    public function __construct(
        private readonly CityRepositoryInterface $cities,
    ) {}

    /**
     * @return LengthAwarePaginator<int, CityEntity>
     */
    public function execute(int $perPage = 15): LengthAwarePaginator
    {
        return $this->cities->paginate($perPage);
    }
}
