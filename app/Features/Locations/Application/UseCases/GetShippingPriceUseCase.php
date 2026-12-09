<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Domain\Entities\ShippingPriceEntity;
use App\Features\Locations\Domain\Repositories\ShippingPriceRepositoryInterface;

class GetShippingPriceUseCase
{
    public function __construct(
        private readonly ShippingPriceRepositoryInterface $shippingPrices,
    ) {}

    public function execute(int $id): ?ShippingPriceEntity
    {
        return $this->shippingPrices->findById($id);
    }
}
