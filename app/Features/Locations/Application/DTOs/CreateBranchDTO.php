<?php

namespace App\Features\Locations\Application\DTOs;

use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Customers\Domain\Enums\ShipmentVisibility;

final readonly class CreateBranchDTO
{
    public function __construct(
        public string $name,
        public BranchStatus $status,
        public ?string $addressDetails,
        public ?float $latitude,
        public ?float $longitude,
        public int $cityId,
        public ?int $districtId,
        public ?int $managerEmployeeId,
        public ShipmentVisibility $shipmentVisibility = ShipmentVisibility::Own,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            name: $data['name'],
            status: isset($data['status']) ? BranchStatus::from($data['status']) : BranchStatus::Active,
            addressDetails: $data['address_details'] ?? null,
            latitude: isset($data['latitude']) ? (float) $data['latitude'] : null,
            longitude: isset($data['longitude']) ? (float) $data['longitude'] : null,
            cityId: (int) $data['city_id'],
            districtId: isset($data['district_id']) ? (int) $data['district_id'] : null,
            managerEmployeeId: isset($data['manager_employee_id']) ? (int) $data['manager_employee_id'] : null,
            shipmentVisibility: isset($data['shipment_visibility']) ? ShipmentVisibility::from($data['shipment_visibility']) : ShipmentVisibility::Own,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'status' => $this->status->value,
            'address_details' => $this->addressDetails,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'city_id' => $this->cityId,
            'district_id' => $this->districtId,
            'manager_employee_id' => $this->managerEmployeeId,
            'shipment_visibility' => $this->shipmentVisibility->value,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
