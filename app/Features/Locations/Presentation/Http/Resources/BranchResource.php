<?php

namespace App\Features\Locations\Presentation\Http\Resources;

use App\Features\Customers\Domain\BranchShipmentPermissions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $this->status->value,
            'address_details' => $this->addressDetails,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'city_id' => $this->cityId,
            'district_id' => $this->districtId,
            'manager_employee_id' => $this->managerEmployeeId,
            'shipment_permissions' => BranchShipmentPermissions::normalize(
                $this->shipmentPermissions === [] ? null : $this->shipmentPermissions,
            ),
            'created_at' => $this->createdAt?->format(DATE_ATOM),
            'updated_at' => $this->updatedAt?->format(DATE_ATOM),
        ];
    }
}
