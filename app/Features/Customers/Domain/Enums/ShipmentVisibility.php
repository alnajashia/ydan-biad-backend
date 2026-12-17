<?php

namespace App\Features\Customers\Domain\Enums;

/**
 * How much of the shipment network a branch's staff may see in the
 * branch-scoped shipment list/search/detail (Ahmed, 2026-12-17).
 * Set per branch by the admin; default Own preserves the previous
 * behaviour (sender or receiver side is my branch).
 */
enum ShipmentVisibility: string
{
    /** Every shipment in the system. */
    case All = 'all';

    /** Sender branch or receiver branch is my branch. */
    case Own = 'own';

    /** Physically at my branch (at_source_branch here, or
     *  at_destination_branch here). */
    case Warehouse = 'warehouse';

    /** Pickup district or receiver district is my branch's district. */
    case District = 'district';

    public function label(): string
    {
        return match ($this) {
            self::All => 'كل الشحنات',
            self::Own => 'شحنات الفرع فقط',
            self::Warehouse => 'الشحنات الموجودة في مخزن الفرع',
            self::District => 'شحنات مديرية الفرع',
        };
    }
}
