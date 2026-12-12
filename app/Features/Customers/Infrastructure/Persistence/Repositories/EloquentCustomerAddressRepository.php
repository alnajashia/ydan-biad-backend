<?php

namespace App\Features\Customers\Infrastructure\Persistence\Repositories;

use App\Features\Customers\Domain\Entities\CustomerAddressEntity;
use App\Features\Customers\Domain\Repositories\CustomerAddressRepositoryInterface;
use App\Features\Customers\Infrastructure\Persistence\Mappers\CustomerAddressMapper;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerAddress;

class EloquentCustomerAddressRepository implements CustomerAddressRepositoryInterface
{
    /**
     * @return list<CustomerAddressEntity>
     */
    public function listForCustomer(int $customerId): array
    {
        return CustomerAddress::query()
            ->with(['city', 'district'])
            ->where('customer_id', $customerId)
            ->orderByDesc('is_default')
            ->latest()
            ->get()
            ->map(fn (CustomerAddress $m): CustomerAddressEntity => CustomerAddressMapper::toEntity($m))
            ->all();
    }

    public function findByIdForCustomer(int $addressId, int $customerId): ?CustomerAddressEntity
    {
        $model = CustomerAddress::query()
            ->with(['city', 'district'])
            ->where('id', $addressId)
            ->where('customer_id', $customerId)
            ->first();

        return $model !== null ? CustomerAddressMapper::toEntity($model) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $customerId, array $data): CustomerAddressEntity
    {
        if (! empty($data['is_default'])) {
            CustomerAddress::query()
                ->where('customer_id', $customerId)
                ->update(['is_default' => false]);
        }

        $model = CustomerAddress::create([
            ...$data,
            'customer_id' => $customerId,
        ]);
        $model->loadMissing(['city', 'district']);

        return CustomerAddressMapper::toEntity($model);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $addressId, int $customerId, array $data): ?CustomerAddressEntity
    {
        $model = CustomerAddress::query()
            ->where('id', $addressId)
            ->where('customer_id', $customerId)
            ->first();

        if ($model === null) {
            return null;
        }

        if (! empty($data['is_default'])) {
            CustomerAddress::query()
                ->where('customer_id', $customerId)
                ->where('id', '!=', $addressId)
                ->update(['is_default' => false]);
        }

        $model->update($data);
        $model->refresh();
        $model->loadMissing(['city', 'district']);

        return CustomerAddressMapper::toEntity($model);
    }

    public function delete(int $addressId, int $customerId): bool
    {
        return (bool) CustomerAddress::query()
            ->where('id', $addressId)
            ->where('customer_id', $customerId)
            ->delete();
    }
}
