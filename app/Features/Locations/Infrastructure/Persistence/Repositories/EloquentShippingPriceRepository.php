<?php

namespace App\Features\Locations\Infrastructure\Persistence\Repositories;

use App\Features\Customers\Infrastructure\Persistence\Models\ShippingPrice;
use App\Features\Locations\Domain\Entities\ShippingPriceEntity;
use App\Features\Locations\Domain\Repositories\ShippingPriceRepositoryInterface;
use App\Features\Locations\Infrastructure\Persistence\Mappers\ShippingPriceMapper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentShippingPriceRepository implements ShippingPriceRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ShippingPriceEntity
    {
        $model = ShippingPrice::create($data);

        return ShippingPriceMapper::toEntity($model);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $priceId, array $data): ShippingPriceEntity
    {
        $model = ShippingPrice::query()->findOrFail($priceId);
        $model->update($data);
        $model->refresh();

        return ShippingPriceMapper::toEntity($model);
    }

    public function delete(int $priceId): bool
    {
        $model = ShippingPrice::query()->find($priceId);

        if ($model === null) {
            return false;
        }

        return (bool) $model->delete();
    }

    public function findById(int $id): ?ShippingPriceEntity
    {
        $model = ShippingPrice::query()->find($id);

        return $model !== null ? ShippingPriceMapper::toEntity($model) : null;
    }

    /**
     * @return LengthAwarePaginator<int, ShippingPriceEntity>
     */
    public function paginate(int $perPage = 15, ?int $sourceCityId = null, ?int $destinationCityId = null): LengthAwarePaginator
    {
        $query = ShippingPrice::query()->latest();

        if ($sourceCityId !== null) {
            $query->where('source_city_id', $sourceCityId);
        }

        if ($destinationCityId !== null) {
            $query->where('destination_city_id', $destinationCityId);
        }

        $paginator = $query->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn (ShippingPrice $model): ShippingPriceEntity => ShippingPriceMapper::toEntity($model),
            ),
        );

        return $paginator;
    }
}
