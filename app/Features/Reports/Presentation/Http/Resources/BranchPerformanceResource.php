<?php

namespace App\Features\Reports\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchPerformanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'branch_id' => $this->branchId,
            'branch_name' => $this->branchName,
            'branch_status' => $this->branchStatus->value,
            'shipments_sent' => $this->shipmentsSent,
            'shipments_received' => $this->shipmentsReceived,
            'delivered_shipments' => $this->deliveredShipments,
            'in_progress_shipments' => $this->inProgressShipments,
            'revenue' => $this->revenue,
            'active_employees' => $this->activeEmployees,
        ];
    }
}
