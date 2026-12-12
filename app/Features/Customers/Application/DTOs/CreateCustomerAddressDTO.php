<?php

namespace App\Features\Customers\Application\DTOs;

final readonly class CreateCustomerAddressDTO
{
    public function __construct(
        public string $label,
        public int $cityId,
        public ?int $districtId,
        public string $addressLine,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public bool $isDefault = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            label: $data['label'] ?? 'المنزل',
            cityId: (int) $data['city_id'],
            districtId: isset($data['district_id']) ? (int) $data['district_id'] : null,
            addressLine: $data['address_line'],
            latitude: isset($data['latitude']) ? (float) $data['latitude'] : null,
            longitude: isset($data['longitude']) ? (float) $data['longitude'] : null,
            isDefault: (bool) ($data['is_default'] ?? false),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return [
            'label' => $this->label,
            'city_id' => $this->cityId,
            'district_id' => $this->districtId,
            'address_line' => $this->addressLine,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'is_default' => $this->isDefault,
        ];
    }
}
