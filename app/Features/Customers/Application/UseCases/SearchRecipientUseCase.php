<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Domain\ValueObjects\PhoneNumber;
use App\Features\Users\Infrastructure\Persistence\Models\User;

/**
 * Recipient lookup by phone: returns the registered customer's public
 * profile (name, phone, city, district) when a matching customer exists.
 * The sender confirms the match on their side — nothing here auto-fills
 * a shipment.
 *
 * @return array{name: string, phone: string, city: string|null, district: string|null}|null
 */
class SearchRecipientUseCase
{
    public function execute(PhoneNumber $phone): ?array
    {
        $user = User::query()
            ->with(['customer.cityRef', 'customer.districtRef'])
            ->where('phone', $phone->value)
            ->where('role', UserRole::Customer)
            ->first();

        if ($user === null || $user->customer === null) {
            return null;
        }

        $customer = $user->customer;

        return [
            'name' => $user->full_name,
            'phone' => $user->phone,
            'city' => $customer->cityRef?->name_ar ?? $customer->city,
            'district' => $customer->districtRef?->name_ar ?? $customer->district,
        ];
    }
}
