<?php

namespace App\Features\Employees\Domain\Enums;

enum EmployeeJobTitle: string
{
    case Receptionist = 'receptionist';
    case WarehouseKeeper = 'warehouse_keeper';
    case BranchSupervisor = 'branch_supervisor';
}
