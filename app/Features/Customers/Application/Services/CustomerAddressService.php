<?php

namespace App\Features\Customers\Application\Services;

use App\Features\Customers\Application\DTOs\CreateCustomerAddressDTO;
use App\Features\Customers\Domain\Entities\CustomerAddressEntity;
use App\Features\Customers\Domain\Repositories\CustomerAddressRepositoryInterface;
use App\Features\Customers\Domain\Repositories\CustomerRepositoryInterface;

class CustomerAddressService
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly CustomerAddressRepositoryInterface $addresses,
    ) {}

    /**
     * @return list<CustomerAddressEntity>
     */
    public function listForUser(int $userId): array
    {
        $customer = $this->customers->findOrCreateForUser($userId);

        return $this->addresses->listForCustomer($customer->id);
    }

    public function createForUser(int $userId, CreateCustomerAddressDTO $dto): CustomerAddressEntity
    {
        $customer = $this->customers->findOrCreateForUser($userId);

        return $this->addresses->create($customer->id, $dto->toPersistenceArray());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForUser(int $userId, int $addressId, array $data): ?CustomerAddressEntity
    {
        $customer = $this->customers->findOrCreateForUser($userId);

        return $this->addresses->update($addressId, $customer->id, $data);
    }

    public function deleteForUser(int $userId, int $addressId): bool
    {
        $customer = $this->customers->findOrCreateForUser($userId);

        return $this->addresses->delete($addressId, $customer->id);
    }
}
