<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Application\DTOs\CreateShippingPriceDTO;
use App\Features\Locations\Domain\Entities\ShippingPriceEntity;
use App\Features\Locations\Domain\Repositories\ShippingPriceRepositoryInterface;

class CreateShippingPriceUseCase
{
    public function __construct(
        private readonly ShippingPriceRepositoryInterface $shippingPrices,
    ) {}

    public function execute(CreateShippingPriceDTO $dto): ShippingPriceEntity
    {
        return $this->shippingPrices->create($dto->toPersistenceArray());
    }
}
