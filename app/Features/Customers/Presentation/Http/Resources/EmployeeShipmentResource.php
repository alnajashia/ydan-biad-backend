<?php

namespace App\Features\Customers\Presentation\Http\Resources;

use Illuminate\Http\Request;

/**
 * Shipment shape for branch employees: everything the customer-facing
 * ShipmentResource exposes, plus the sender customer's identity and the
 * shipment's verification-code states. Codes themselves are never
 * exposed — only metadata (type, whether verified, whether expired,
 * and the timestamps) so an employee can see how far the custody chain
 * has progressed without ever holding another party's secret.
 */
class EmployeeShipmentResource extends ShipmentResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = parent::toArray($request);

        $data['customer'] = $this->whenLoaded('customer', fn () => [
            'id' => $this->customer->id,
            'user_id' => $this->customer->user_id,
            'name' => $this->customer->user?->full_name,
            'phone' => $this->customer->user?->phone,
            'city' => $this->customer->cityRef?->name_ar,
            'district' => $this->customer->districtRef?->name_ar,
        ]);

        $data['verifications'] = $this->whenLoaded('verifications', fn () => $this->verifications
            ->sortBy('id')
            ->map(fn ($verification) => [
                'type' => $verification->verification_type?->value ?? $verification->verification_type,
                'verified' => $verification->verified_at !== null,
                'expired' => $verification->verified_at === null && $verification->expires_at->isPast(),
                'expires_at' => $verification->expires_at?->toAtomString(),
                'verified_at' => $verification->verified_at?->toAtomString(),
            ])
            ->values()
            ->all());

        return $data;
    }
}
