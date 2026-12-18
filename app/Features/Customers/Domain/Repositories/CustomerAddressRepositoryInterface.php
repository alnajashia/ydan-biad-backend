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
     * Create the customer's single saved address, or replace it in
     * place when one already exists (one address per customer).
     *
     * @param  array<string, mixed>  $data
     */
    public function upsertForCustomer(int $customerId, array $data): CustomerAddressEntity;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $addressId, int $customerId, array $data): ?CustomerAddressEntity;

    public function delete(int $addressId, int $customerId): bool;
}
