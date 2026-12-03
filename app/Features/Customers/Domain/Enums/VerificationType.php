<?php

namespace App\Features\Customers\Domain\Enums;

enum VerificationType: string
{
    case PickupFromCustomer = 'pickup_from_customer';
    case BranchHandover = 'branch_handover';
    case DeliveryToRecipient = 'delivery_to_recipient';
}
