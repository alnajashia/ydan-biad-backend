<?php

namespace App\Features\Locations\Domain\Repositories;

use App\Features\Locations\Domain\Entities\ShippingPriceEntity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ShippingPriceRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ShippingPriceEntity;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $priceId, array $data): ShippingPriceEntity;

    public function delete(int $priceId): bool;

    public function findById(int $id): ?ShippingPriceEntity;

    /**
     * @return LengthAwarePaginator<int, ShippingPriceEntity>
     */
    public function paginate(int $perPage = 15, ?int $sourceCityId = null, ?int $destinationCityId = null): LengthAwarePaginator;
}
