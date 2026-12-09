<?php

namespace App\Features\Locations\Infrastructure\Persistence\Repositories;

use App\Features\Customers\Infrastructure\Persistence\Models\District;
use App\Features\Locations\Domain\Entities\DistrictEntity;
use App\Features\Locations\Domain\Repositories\DistrictRepositoryInterface;
use App\Features\Locations\Infrastructure\Persistence\Mappers\DistrictMapper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentDistrictRepository implements DistrictRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): DistrictEntity
    {
        $model = District::create($data);

        return DistrictMapper::toEntity($model);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $districtId, array $data): DistrictEntity
    {
        $model = District::query()->findOrFail($districtId);
        $model->update($data);
        $model->refresh();

        return DistrictMapper::toEntity($model);
    }

    public function delete(int $districtId): bool
    {
        $model = District::query()->find($districtId);

        if ($model === null) {
            return false;
        }

        return (bool) $model->delete();
    }

    public function findById(int $id): ?DistrictEntity
    {
        $model = District::query()->find($id);

        return $model !== null ? DistrictMapper::toEntity($model) : null;
    }

    /**
     * @return LengthAwarePaginator<int, DistrictEntity>
     */
    public function paginate(int $perPage = 15, ?int $cityId = null): LengthAwarePaginator
    {
        $query = District::query()->latest();

        if ($cityId !== null) {
            $query->where('city_id', $cityId);
        }

        $paginator = $query->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn (District $model): DistrictEntity => DistrictMapper::toEntity($model),
            ),
        );

        return $paginator;
    }
}
