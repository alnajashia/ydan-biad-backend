<?php

namespace App\Features\Locations\Presentation\Http\Requests;

use App\Features\Customers\Domain\BranchShipmentPermissions;
use App\Features\Customers\Domain\Enums\ShipmentScope;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Validation rules for the branch shipment-permission matrix
 * ({"view":[scopes],"create":[...],"edit":[...],"delete":[...]}),
 * shared by branch create/update and the dedicated admin endpoint.
 * Any subset of actions may be sent; omitted actions are left as-is
 * (or defaulted on create). Unknown actions and unknown scopes are
 * rejected; an empty list is allowed and denies the action.
 */
final class ShipmentPermissionsRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(bool $required): array
    {
        $scopeValues = array_map(
            static fn (ShipmentScope $scope): string => $scope->value,
            ShipmentScope::cases(),
        );

        $rules = [
            'shipment_permissions' => [
                $required ? 'required' : 'sometimes',
                'array',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_array($value)) {
                        return;
                    }
                    foreach (array_keys($value) as $action) {
                        if (! in_array($action, BranchShipmentPermissions::ACTIONS, true)) {
                            $fail("The {$attribute} field contains an unknown action: {$action}.");
                        }
                    }
                },
            ],
        ];

        foreach (BranchShipmentPermissions::ACTIONS as $action) {
            $rules["shipment_permissions.{$action}"] = ['sometimes', 'array'];
            $rules["shipment_permissions.{$action}.*"] = ['string', Rule::in($scopeValues)];
        }

        return $rules;
    }
}
