<?php

namespace App\Features\Locations\Domain\Repositories;

use App\Features\Locations\Domain\Entities\DistrictEntity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DistrictRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): DistrictEntity;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $districtId, array $data): DistrictEntity;

    public function delete(int $districtId): bool;

    public function findById(int $id): ?DistrictEntity;

    /**
     * @return LengthAwarePaginator<int, DistrictEntity>
     */
    public function paginate(int $perPage = 15, ?int $cityId = null): LengthAwarePaginator;
}
