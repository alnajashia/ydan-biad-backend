<?php

namespace App\Features\Reports\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'users' => [
                'total' => $this->totalUsers,
                'by_role' => $this->usersByRole,
                'pending_activations' => $this->pendingActivations,
            ],
            'branches' => [
                'active' => $this->activeBranches,
            ],
            'shipments' => [
                'total' => $this->totalShipments,
                'by_status' => $this->shipmentsByStatus,
                'delivered' => $this->deliveredShipments,
            ],
            'revenue' => [
                'total' => $this->totalRevenue,
                'today' => $this->todayRevenue,
                'this_month' => $this->thisMonthRevenue,
            ],
        ];
    }
}
