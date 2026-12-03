<?php

namespace App\Features\Customers\Application\DTOs;

final readonly class ShipmentPriceBreakdown
{
    public function __construct(
        public float $routePrice,
        public float $pricePerKg,
        public float $totalWeight,
        public float $weightCharge,
        public float $deliveryFee,
        public float $total,
    ) {}
}
