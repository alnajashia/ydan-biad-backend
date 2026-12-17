<?php

namespace App\Features\Customers\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WarehouseTransferResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_id' => $this->shipment_id,
            'shipment' => $this->whenLoaded('shipment', fn () => new ShipmentResource($this->shipment)),
            'initiated_by_employee_id' => $this->initiated_by_employee_id,
            'initiated_by_name' => $this->whenLoaded(
                'initiatedBy',
                fn () => $this->initiatedBy?->relationLoaded('user') ? $this->initiatedBy->user?->full_name : null,
            ),
            'confirmed_by_keeper_id' => $this->confirmed_by_keeper_id,
            'confirmed_by_name' => $this->whenLoaded(
                'confirmedBy',
                fn () => $this->confirmedBy?->relationLoaded('user') ? $this->confirmedBy->user?->full_name : null,
            ),
            'status' => $this->status->value,
            'created_at' => $this->created_at?->format(DATE_ATOM),
            'updated_at' => $this->updated_at?->format(DATE_ATOM),
        ];
    }
}
