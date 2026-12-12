<?php

namespace App\Features\Customers\Application\Services;

use App\Features\Customers\Application\DTOs\ShipmentPriceBreakdown;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\ShippingPrice;

/**
 * The single shipment price calculator for the whole system.
 *
 * Formula: total = (price_per_kg × total weight) + intra-city delivery fee (home pickup only).
 *
 * The per-kg rate comes from the matched shipping_prices row (managed by
 * the admin, mandatory). When no row matches the route, the default per-kg
 * rate below applies.
 *
 * The intra-city delivery fee is the SENDER branch's delivery_price, and it
 * applies ONLY when the sender asks for home pickup (pickup methods
 * current_address / another_address): the courier collects the shipment
 * from the sender's home and brings it to the source branch (admin brief
 * §5c). When the sender brings the shipment to the branch themselves
 * (branch_dropoff), no delivery fee is charged. The destination branch's
 * delivery_price is a different leg — it is charged only when the recipient
 * requests home delivery (see RequestHomeDeliveryUseCase).
 */
class ShipmentPricingService
{
    public const DEFAULT_PRICE_PER_KG = 500.0;

    public function calculate(?ShippingPrice $shippingPrice, ?Branch $senderBranch, float $totalWeight, bool $homePickup = false): ShipmentPriceBreakdown
    {
        $pricePerKg = $shippingPrice?->price_per_kg !== null
            ? (float) $shippingPrice->price_per_kg
            : self::DEFAULT_PRICE_PER_KG;
        $weightCharge = $pricePerKg * $totalWeight;
        $deliveryFee = $homePickup && $senderBranch !== null ? (float) $senderBranch->delivery_price : 0.0;

        return new ShipmentPriceBreakdown(
            pricePerKg: $pricePerKg,
            totalWeight: $totalWeight,
            weightCharge: round($weightCharge, 2),
            deliveryFee: $deliveryFee,
            total: round($weightCharge + $deliveryFee, 2),
        );
    }
}
