<?php

namespace App\Features\Employees\Application\UseCases;

use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Domain\Enums\UserStatus;
use App\Features\Users\Infrastructure\Persistence\Models\User;

/**
 * Courier roster for the branch-manager console's assignment
 * dropdowns (Ahmed, 2026-12-17): the form must never ask for a raw
 * courier ID, so the console picks from active courier accounts by
 * name and phone instead.
 */
class ListBranchManagerCouriersUseCase
{
    /**
     * @return list<array{id: int, full_name: string, phone: string}>
     */
    public function execute(): array
    {
        return User::query()
            ->where('role', UserRole::Courier->value)
            ->where('status', UserStatus::Active->value)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'phone'])
            ->map(fn (User $courier): array => [
                'id' => $courier->id,
                'full_name' => $courier->full_name,
                'phone' => $courier->phone,
            ])
            ->all();
    }
}
