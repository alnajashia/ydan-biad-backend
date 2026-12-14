<?php

namespace App\Features\Locations\Application\DTOs;

use App\Features\Customers\Domain\Enums\BranchStatus;

final readonly class UpdateBranchDTO
{
    public function __construct(
        public ?string $name = null,
        public ?BranchStatus $status = null,
        public ?float $deliveryPrice = null,
        public ?string $addressDetails = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?int $cityId = null,
        public ?int $districtId = null,
        public ?int $managerEmployeeId = null,
        public bool $managerEmployeeIdProvided = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            status: isset($data['status']) ? BranchStatus::from($data['status']) : null,
            deliveryPrice: isset($data['delivery_price']) ? (float) $data['delivery_price'] : null,
            addressDetails: $data['address_details'] ?? null,
            latitude: isset($data['latitude']) ? (float) $data['latitude'] : null,
            longitude: isset($data['longitude']) ? (float) $data['longitude'] : null,
            cityId: isset($data['city_id']) ? (int) $data['city_id'] : null,
            districtId: isset($data['district_id']) ? (int) $data['district_id'] : null,
            managerEmployeeId: isset($data['manager_employee_id']) ? (int) $data['manager_employee_id'] : null,
            managerEmployeeIdProvided: array_key_exists('manager_employee_id', $data),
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
            'delivery_price' => $this->deliveryPrice,
            'address_details' => $this->addressDetails,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'city_id' => $this->cityId,
            'district_id' => $this->districtId,
        ], static fn (mixed $v): bool => $v !== null);

        // Clearing the manager («بدون مدير») sends an explicit null,
        // which the filter above would drop.
        if ($this->managerEmployeeIdProvided) {
            $data['manager_employee_id'] = $this->managerEmployeeId;
        }

        return $data;
    }
}
