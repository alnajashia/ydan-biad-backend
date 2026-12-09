<?php

namespace App\Features\Customers\Domain\Enums;

/**
 * Warehouse-transfer state of a shipment (the owner's words:
 * لم يحول / تم التحويل). Independent of ShipmentStatus — a shipment can
 * sit at_branch while its transfer is still pending keeper confirmation.
 */
enum WarehouseState: string
{
    case NotTransferred = 'not_transferred';
    case Transferred = 'transferred';
}
