<?php

namespace App\Features\Customers\Application\Services;

use App\Features\Customers\Application\DTOs\ShipmentPriceBreakdown;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\ShippingPrice;

/**
 * The single shipment price calculator for the whole system.
 *
 * Formula: total = route price + (price_per_kg × total weight) + sender branch delivery fee.
 *
 * The route price and the per-kg rate come from the matched shipping_prices
 * row (managed by the admin). When no row matches the route, the fallback
 * constants below apply; when a row exists without an explicit per-kg rate,
 * the default per-kg rate applies.
 *
 * The delivery fee is the SENDER branch's delivery_price: the price of
 * collecting the shipment from the sender and bringing it to the source
 * branch (admin brief §5c). The destination branch's delivery_price is a
 * different leg — it is charged only when the recipient requests home
 * delivery (see RequestHomeDeliveryUseCase).
 */
class ShipmentPricingService
{
    public const DEFAULT_ROUTE_PRICE = 2500.0;

    public const DEFAULT_PRICE_PER_KG = 500.0;

    public function calculate(?ShippingPrice $shippingPrice, ?Branch $senderBranch, float $totalWeight): ShipmentPriceBreakdown
    {
        $routePrice = $shippingPrice !== null ? (float) $shippingPrice->price : self::DEFAULT_ROUTE_PRICE;
        $pricePerKg = $shippingPrice?->price_per_kg !== null
            ? (float) $shippingPrice->price_per_kg
            : self::DEFAULT_PRICE_PER_KG;
        $weightCharge = $pricePerKg * $totalWeight;
        $deliveryFee = $senderBranch !== null ? (float) $senderBranch->delivery_price : 0.0;

        return new ShipmentPriceBreakdown(
            routePrice: $routePrice,
            pricePerKg: $pricePerKg,
            totalWeight: $totalWeight,
            weightCharge: round($weightCharge, 2),
            deliveryFee: $deliveryFee,
            total: round($routePrice + $weightCharge + $deliveryFee, 2),
        );
    }
}
