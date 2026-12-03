<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Domain\Repositories\ShippingPriceRepositoryInterface;

class DeleteShippingPriceUseCase
{
    public function __construct(
        private readonly ShippingPriceRepositoryInterface $shippingPrices,
    ) {}

    public function execute(int $priceId): bool
    {
        return $this->shippingPrices->delete($priceId);
    }
}
