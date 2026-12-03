<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Application\DTOs\UpdateShippingPriceDTO;
use App\Features\Locations\Domain\Entities\ShippingPriceEntity;
use App\Features\Locations\Domain\Repositories\ShippingPriceRepositoryInterface;

class UpdateShippingPriceUseCase
{
    public function __construct(
        private readonly ShippingPriceRepositoryInterface $shippingPrices,
    ) {}

    public function execute(int $priceId, UpdateShippingPriceDTO $dto): ShippingPriceEntity
    {
        return $this->shippingPrices->update($priceId, $dto->toPersistenceArray());
    }
}
