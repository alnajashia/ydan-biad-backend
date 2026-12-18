<?php

namespace App\Features\Locations\Application\DTOs;

use App\Features\Customers\Domain\BranchShipmentPermissions;
use App\Features\Customers\Domain\Enums\BranchStatus;

final readonly class UpdateBranchDTO
{
    public function __construct(
        public ?string $name = null,
        public ?BranchStatus $status = null,
        public ?string $addressDetails = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?int $cityId = null,
        public ?int $districtId = null,
        public ?int $managerEmployeeId = null,
        public bool $managerEmployeeIdProvided = false,
        /** @var array<string, list<string>>|null Partial matrix; omitted actions keep their current scopes. */
        public ?array $shipmentPermissions = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            status: isset($data['status']) ? BranchStatus::from($data['status']) : null,
            addressDetails: $data['address_details'] ?? null,
            latitude: isset($data['latitude']) ? (float) $data['latitude'] : null,
            longitude: isset($data['longitude']) ? (float) $data['longitude'] : null,
            cityId: isset($data['city_id']) ? (int) $data['city_id'] : null,
            districtId: isset($data['district_id']) ? (int) $data['district_id'] : null,
            managerEmployeeId: isset($data['manager_employee_id']) ? (int) $data['manager_employee_id'] : null,
            managerEmployeeIdProvided: array_key_exists('manager_employee_id', $data),
            shipmentPermissions: isset($data['shipment_permissions']) && is_array($data['shipment_permissions'])
                ? array_map(
                    static fn (mixed $scopes): array => BranchShipmentPermissions::normalizeScopes($scopes),
                    array_intersect_key($data['shipment_permissions'], array_flip(BranchShipmentPermissions::ACTIONS)),
                )
                : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        $data = array_filter([
            'name' => $this->name,
            'status' => $this->status?->value,
            'address_details' => $this->addressDetails,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'city_id' => $this->cityId,
            'district_id' => $this->districtId,
            'shipment_permissions' => $this->shipmentPermissions,
        ], static fn (mixed $v): bool => $v !== null);

        // Clearing the manager («بدون مدير») sends an explicit null,
        // which the filter above would drop.
        if ($this->managerEmployeeIdProvided) {
            $data['manager_employee_id'] = $this->managerEmployeeId;
        }

        return $data;
    }
}
