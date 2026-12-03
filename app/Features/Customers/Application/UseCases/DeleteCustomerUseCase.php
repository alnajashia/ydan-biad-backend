<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Domain\Repositories\CustomerRepositoryInterface;

class DeleteCustomerUseCase
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
    ) {}

    public function execute(int $customerId): bool
    {
        return $this->customers->delete($customerId);
    }
}
