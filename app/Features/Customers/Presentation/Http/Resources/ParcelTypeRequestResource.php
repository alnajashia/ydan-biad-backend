<?php

namespace App\Features\Customers\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParcelTypeRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'customer_name' => $this->whenLoaded('customer', fn () => $this->customer->user?->full_name),
            'customer_phone' => $this->whenLoaded('customer', fn () => $this->customer->user?->phone),
            'requested_name' => $this->requested_name,
            'description' => $this->description,
            'status' => $this->status->value,
            'created_at' => $this->created_at?->format(DATE_ATOM),
            'updated_at' => $this->updated_at?->format(DATE_ATOM),
        ];
    }
}
