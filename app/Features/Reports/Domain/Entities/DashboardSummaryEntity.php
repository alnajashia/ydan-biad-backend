<?php

namespace App\Features\Reports\Domain\Entities;

final readonly class DashboardSummaryEntity
{
    /**
     * @param  array<string, int>  $usersByRole
     * @param  array<string, int>  $shipmentsByStatus
     */
    public function __construct(
        public int $totalUsers,
        public array $usersByRole,
        public int $pendingActivations,
        public int $activeBranches,
        public int $totalShipments,
        public array $shipmentsByStatus,
        public int $deliveredShipments,
        public float $totalRevenue,
        public float $todayRevenue,
        public float $thisMonthRevenue,
    ) {}
}
