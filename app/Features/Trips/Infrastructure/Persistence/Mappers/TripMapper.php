<?php

namespace App\Features\Trips\Infrastructure\Persistence\Mappers;

use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Trips\Domain\Entities\TripEntity;
use App\Features\Trips\Infrastructure\Persistence\Models\Trip;

final class TripMapper
{
    public static function toEntity(Trip $trip): TripEntity
    {
        $shipments = null;

        if ($trip->relationLoaded('shipments')) {
            $shipments = $trip->shipments
                ->map(fn (Shipment $shipment): array => [
                    'id' => $shipment->id,
                    'tracking_number' => $shipment->tracking_number,
                    'status' => $shipment->status->value,
                    'total_weight' => (float) $shipment->total_weight,
                ])
                ->all();
        }

        return new TripEntity(
            id: $trip->id,
            tripNumber: $trip->trip_number,
            sourceBranchId: $trip->source_branch_id,
            destinationBranchId: $trip->destination_branch_id,
            driverUserId: $trip->driver_user_id,
            status: $trip->status,
            createdByEmployeeId: $trip->created_by_employee_id,
            vehicleId: $trip->vehicle_id,
            departedAt: $trip->departed_at?->toDateTimeImmutable(),
            arrivedAt: $trip->arrived_at?->toDateTimeImmutable(),
            otpHandedOverAt: $trip->otp_handed_over_at?->toDateTimeImmutable(),
            otpReceivedAt: $trip->otp_received_at?->toDateTimeImmutable(),
            notes: $trip->notes,
            shipmentsCount: (int) ($trip->shipments_count ?? ($shipments !== null ? count($shipments) : $trip->shipments()->count())),
            totalWeight: (float) ($trip->shipments_sum_total_weight ?? ($shipments !== null
                ? array_sum(array_column($shipments, 'total_weight'))
                : $trip->shipments()->sum('total_weight'))),
            shipments: $shipments,
            createdAt: $trip->created_at?->toDateTimeImmutable(),
            updatedAt: $trip->updated_at?->toDateTimeImmutable(),
            driverName: $trip->driver?->full_name,
            driverPhone: $trip->driver?->phone,
            sourceBranchName: $trip->relationLoaded('sourceBranch') ? $trip->sourceBranch?->name : null,
            destinationBranchName: $trip->relationLoaded('destinationBranch') ? $trip->destinationBranch?->name : null,
            vehiclePlate: $trip->relationLoaded('vehicle') ? $trip->vehicle?->plate_number : null,
            vehicleModel: $trip->relationLoaded('vehicle') ? $trip->vehicle?->model : null,
            vehicleType: $trip->relationLoaded('vehicle') ? $trip->vehicle?->type : null,
            vehicleTypeName: $trip->relationLoaded('vehicle') && $trip->vehicle?->relationLoaded('vehicleType')
                ? $trip->vehicle->vehicleType?->name_ar
                : null,
        );
    }
}
