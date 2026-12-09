<?php

namespace App\Features\Customers\Domain\Enums;

enum WarehouseTransferStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
}
