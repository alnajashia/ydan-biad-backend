<?php

namespace App\Features\Customers\Domain\Enums;

/**
 * The two kinds of courier tasks a shipment can generate: collecting it
 * from the sender (pickup) and handing it to the recipient (delivery).
 */
enum CourierTaskKind: string
{
    case Pickup = 'pickup';
    case Delivery = 'delivery';
}
