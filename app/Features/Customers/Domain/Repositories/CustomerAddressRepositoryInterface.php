<?php

namespace App\Features\Customers\Domain\Repositories;

use App\Features\Customers\Domain\Entities\CustomerAddressEntity;

interface CustomerAddressRepositoryInterface
{
    /**
     * @return list<CustomerAddressEntity>
     */
    public function listForCustomer(int $customerId): array;

    public function findByIdForCustomer(int $addressId, int $customerId): ?CustomerAddressEntity;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $customerId, array $data): CustomerAddressEntity;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $addressId, int $customerId, array $data): ?CustomerAddressEntity;

    public function delete(int $addressId, int $customerId): bool;
}
