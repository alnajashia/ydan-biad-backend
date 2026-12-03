<?php

namespace App\Features\Customers\Infrastructure\Persistence\Repositories;

use App\Features\Customers\Domain\Entities\CustomerEntity;
use App\Features\Customers\Domain\Repositories\CustomerRepositoryInterface;
use App\Features\Customers\Infrastructure\Persistence\Mappers\CustomerMapper;
use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): CustomerEntity
    {
        $model = Customer::create($data);

        return CustomerMapper::toEntity($model);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $customerId, array $data): CustomerEntity
    {
        $model = Customer::query()->findOrFail($customerId);
        $model->update($data);
        $model->refresh();

        return CustomerMapper::toEntity($model);
    }

    public function delete(int $customerId): bool
    {
        $model = Customer::query()->find($customerId);

        if ($model === null) {
            return false;
        }

        return (bool) $model->delete();
    }

    public function findById(int $id): ?CustomerEntity
    {
        $model = Customer::query()->find($id);

        return $model !== null ? CustomerMapper::toEntity($model) : null;
    }

    public function findByUserId(int $userId): ?CustomerEntity
    {
        $model = Customer::query()->where('user_id', $userId)->first();

        return $model !== null ? CustomerMapper::toEntity($model) : null;
    }

    public function findOrCreateForUser(int $userId): CustomerEntity
    {
        $model = Customer::query()->firstOrCreate(['user_id' => $userId]);

        return CustomerMapper::toEntity($model);
    }

    /**
     * @return LengthAwarePaginator<int, CustomerEntity>
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        $paginator = Customer::query()->latest()->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn (Customer $model): CustomerEntity => CustomerMapper::toEntity($model),
            ),
        );

        return $paginator;
    }
}
