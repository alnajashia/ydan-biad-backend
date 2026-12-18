<?php

namespace App\Features\Customers\Domain;

use App\Features\Customers\Domain\Enums\ShipmentScope;

/**
 * The per-branch shipment permission matrix stored as JSON in
 * branches.shipment_permissions (Ahmed, 2026-12-17):
 *
 *   {"view":[scopes],"create":[scopes],"edit":[scopes],"delete":[scopes]}
 *
 * Scopes are ShipmentScope values (all|branch|warehouse|district|city)
 * and combine as a union within an action, except 'all' which is
 * exclusive — when present the other scopes of that action are dropped.
 * An empty list denies the action for the branch's staff. This
 * replaces the single branches.shipment_visibility value, which only
 * governed viewing.
 */
final class BranchShipmentPermissions
{
    /** @var list<string> */
    public const ACTIONS = ['view', 'create', 'edit', 'delete'];

    /**
     * Default for a new branch: every action scoped to the branch
     * itself (the behaviour staff had before this matrix existed).
     *
     * @return array<string, list<string>>
     */
    public static function defaults(): array
    {
        return [
            'view' => [ShipmentScope::Branch->value],
            'create' => [ShipmentScope::Branch->value],
            'edit' => [ShipmentScope::Branch->value],
            'delete' => [ShipmentScope::Branch->value],
        ];
    }

    /**
     * Backfill mapping from the old single shipment_visibility value:
     * it governed viewing only, so it becomes the view scope while
     * create/edit/delete keep the branch-scoped default staff had.
     *
     * @return array<string, list<string>>
     */
    public static function fromVisibility(?string $visibility): array
    {
        $view = match ($visibility) {
            'all' => [ShipmentScope::All->value],
            'warehouse' => [ShipmentScope::Warehouse->value],
            'district' => [ShipmentScope::District->value],
            // 'own' and anything unknown keep the previous default.
            default => [ShipmentScope::Branch->value],
        };

        return array_merge(self::defaults(), ['view' => $view]);
    }

    /**
     * Normalize any stored / submitted value into the full matrix:
     * every action present, only known scopes, canonical order,
     * duplicates removed, 'all' exclusive. A null / non-array value
     * (legacy row) yields the defaults; a missing action inside an
     * array means that action is denied (empty list).
     *
     * @return array<string, list<string>>
     */
    public static function normalize(mixed $value): array
    {
        if (! is_array($value)) {
            return self::defaults();
        }

        $normalized = [];
        foreach (self::ACTIONS as $action) {
            $normalized[$action] = self::normalizeScopes($value[$action] ?? []);
        }

        return $normalized;
    }

    /**
     * @return list<string>
     */
    public static function normalizeScopes(mixed $scopes): array
    {
        if (! is_array($scopes)) {
            return [];
        }

        $known = array_map(
            static fn (ShipmentScope $scope): string => $scope->value,
            ShipmentScope::cases(),
        );
        $present = array_values(array_intersect($known, array_filter($scopes, 'is_string')));

        // 'all' is exclusive within an action.
        if (in_array(ShipmentScope::All->value, $present, true)) {
            return [ShipmentScope::All->value];
        }

        return $present;
    }

    /**
     * Scopes granted for one action of a stored matrix.
     *
     * @return list<string>
     */
    public static function scopesFor(mixed $permissions, string $action): array
    {
        return self::normalize($permissions)[$action] ?? [];
    }
}
