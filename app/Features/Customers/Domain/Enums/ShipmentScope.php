<?php

namespace App\Features\Customers\Domain\Enums;

/**
 * One scope inside a branch's per-action shipment permissions
 * (branches.shipment_permissions, Ahmed 2026-12-17). Scopes within an
 * action combine as a union, except All which is exclusive: when All
 * is present the other scopes of that action are ignored.
 */
enum ShipmentScope: string
{
    /** Every shipment in the system. Exclusive within an action. */
    case All = 'all';

    /** Sent from or received to my branch. */
    case Branch = 'branch';

    /** Physically at my branch (at_source_branch here, or
     *  at_destination_branch here). */
    case Warehouse = 'warehouse';

    /** Pickup district, sender/receiver branch district, or
     *  home-delivery district is my branch's district. */
    case District = 'district';

    /** Pickup city, sender/receiver branch city, or home-delivery
     *  city is my branch's city. */
    case City = 'city';

    public function label(): string
    {
        return match ($this) {
            self::All => 'كل الشحنات',
            self::Branch => 'شحنات الفرع فقط',
            self::Warehouse => 'الشحنات الموجودة في مخزن الفرع',
            self::District => 'شحنات مديرية الفرع',
            self::City => 'شحنات مدينة الفرع',
        };
    }
}
