<?php

namespace App\Features\Trips\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'trip_number' => $this->tripNumber,
            'source_branch_id' => $this->sourceBranchId,
            'source_branch_name' => $this->sourceBranchName,
            'destination_branch_id' => $this->destinationBranchId,
            'destination_branch_name' => $this->destinationBranchName,
            'driver_user_id' => $this->driverUserId,
            'driver' => [
                'id' => $this->driverUserId,
                'full_name' => $this->driverName,
                'phone' => $this->driverPhone,
            ],
            'driver_name' => $this->driverName,
            'driver_phone' => $this->driverPhone,
            'created_by_employee_id' => $this->createdByEmployeeId,
            'vehicle_id' => $this->vehicleId,
            'vehicle_plate' => $this->vehiclePlate,
            'vehicle_model' => $this->vehicleModel,
            'vehicle_type' => $this->vehicleType,
            'vehicle_type_name' => $this->vehicleTypeName,
            'status' => $this->status->value,
            'departed_at' => $this->departedAt?->format(DATE_ATOM),
            'arrived_at' => $this->arrivedAt?->format(DATE_ATOM),
            // Timestamps only — the OTP code itself is never exposed here.
            'otp_handed_over_at' => $this->otpHandedOverAt?->format(DATE_ATOM),
            'otp_received_at' => $this->otpReceivedAt?->format(DATE_ATOM),
            'notes' => $this->notes,
            'shipments_count' => $this->shipmentsCount,
            'total_weight' => $this->totalWeight,
            'shipments' => $this->when($this->shipments !== null, $this->shipments),
            'created_at' => $this->createdAt?->format(DATE_ATOM),
            'updated_at' => $this->updatedAt?->format(DATE_ATOM),
        ];
    }
}
