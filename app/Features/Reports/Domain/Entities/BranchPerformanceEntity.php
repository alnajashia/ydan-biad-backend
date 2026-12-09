<?php

namespace App\Features\Reports\Domain\Entities;

use App\Features\Customers\Domain\Enums\BranchStatus;

final readonly class BranchPerformanceEntity
{
    public function __construct(
        public int $branchId,
        public string $branchName,
        public BranchStatus $branchStatus,
        public int $shipmentsSent,
        public int $shipmentsReceived,
        public int $deliveredShipments,
        public int $inProgressShipments,
        public float $revenue,
        public int $activeEmployees,
    ) {}
}
