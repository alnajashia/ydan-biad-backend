<?php

namespace App\Features\Fleet\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DriverResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->userId,
            'full_name' => $this->fullName,
            'phone' => $this->phone,
            'status' => $this->status->value,
            'vehicles' => VehicleResource::collection($this->vehicles),
        ];
    }
}
