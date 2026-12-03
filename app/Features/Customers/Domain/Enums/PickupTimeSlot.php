<?php

namespace App\Features\Customers\Domain\Enums;

enum PickupTimeSlot: string
{
    case Morning = 'morning';
    case Afternoon = 'afternoon';
    case Evening = 'evening';
}
