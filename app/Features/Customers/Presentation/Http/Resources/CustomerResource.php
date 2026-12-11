<?php

namespace App\Features\Customers\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    /**
     * Matches Flutter `CustomerKeys` 1:1.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'phone_verified_at' => $this->phoneVerifiedAt?->format(DATE_ATOM),
            'verification_code_sent_at' => $this->verificationCodeSentAt?->format(DATE_ATOM),
            'verification_code_expires_at' => $this->verificationCodeExpiresAt?->format(DATE_ATOM),
            'city' => $this->city,
            'district' => $this->district,
            'city_id' => $this->cityId,
            'district_id' => $this->districtId,
            'city_code' => $this->cityCode,
            'district_code' => $this->districtCode,
            'current_address' => $this->currentAddress,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'created_at' => $this->createdAt?->format(DATE_ATOM),
            'updated_at' => $this->updatedAt?->format(DATE_ATOM),
        ];
    }
}
