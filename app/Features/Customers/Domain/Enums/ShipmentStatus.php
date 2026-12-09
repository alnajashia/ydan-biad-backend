<?php

namespace App\Features\Customers\Domain\Enums;

enum ShipmentStatus: string
{
    case Pending = 'pending';
    case WithPickupCourier = 'with_pickup_courier';
    case InTransit = 'in_transit';
    case AtBranch = 'at_branch';
    case InWarehouse = 'in_warehouse';
    case OutForDelivery = 'out_for_delivery';
    case ArrivedAtDestinationBranch = 'arrived_at_destination_branch';
    case AwaitingDelivery = 'awaiting_delivery';
    case Delivered = 'delivered';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}
