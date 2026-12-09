<?php

namespace App\Features\Fleet\Domain\Enums;

enum VehicleType: string
{
    case Truck = 'truck';
    case Van = 'van';
    case Pickup = 'pickup';
    case Motorcycle = 'motorcycle';
}
