<?php

namespace App\Features\Locations\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HolidayResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'date' => $this->date->format('Y-m-d'),
            'name' => $this->name,
            'created_at' => $this->created_at?->format(DATE_ATOM),
            'updated_at' => $this->updated_at?->format(DATE_ATOM),
        ];
    }
}
