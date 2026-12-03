<?php

namespace App\Features\Customers\Domain\Enums;

enum PickupMethod: string
{
    case CurrentAddress = 'current_address';
    case AnotherAddress = 'another_address';
    case BranchDropoff = 'branch_dropoff';
}
