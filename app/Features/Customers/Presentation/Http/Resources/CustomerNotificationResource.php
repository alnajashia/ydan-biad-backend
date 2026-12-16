<?php

namespace App\Features\Customers\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_id' => $this->shipment_id,
            // Human-readable shipment reference; null when the
            // notification is not tied to a shipment.
            'shipment_tracking_number' => $this->shipment?->tracking_number,
            'title' => $this->title,
            'body' => $this->body,
            'is_read' => (bool) $this->is_read,
            'read_at' => $this->read_at?->toAtomString(),
            'created_at' => $this->created_at?->toAtomString(),
        ];
    }
}
