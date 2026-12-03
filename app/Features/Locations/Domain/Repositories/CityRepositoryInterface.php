<?php

namespace App\Features\Locations\Domain\Repositories;

use App\Features\Locations\Domain\Entities\CityEntity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CityRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): CityEntity;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $cityId, array $data): CityEntity;

    public function delete(int $cityId): bool;

    public function findById(int $id): ?CityEntity;

    /**
     * @return LengthAwarePaginator<int, CityEntity>
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator;

    public function countDistricts(int $cityId): int;

    public function countBranches(int $cityId): int;
}
