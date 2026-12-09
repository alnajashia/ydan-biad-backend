<?php

namespace App\Features\Customers\Domain\Enums;

enum ParcelTypeRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
