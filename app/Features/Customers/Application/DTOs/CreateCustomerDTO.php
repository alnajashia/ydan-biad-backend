<?php

namespace App\Features\Customers\Application\DTOs;

final readonly class CreateCustomerDTO
{
    public function __construct(
        public int $userId,
        public ?string $city = null,
        public ?string $district = null,
        public ?int $cityId = null,
        public ?int $districtId = null,
        public ?string $currentAddress = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            userId: (int) $data['user_id'],
            city: $data['city'] ?? null,
            district: $data['district'] ?? null,
            cityId: isset($data['city_id']) ? (int) $data['city_id'] : null,
            districtId: isset($data['district_id']) ? (int) $data['district_id'] : null,
            currentAddress: $data['current_address'] ?? null,
            latitude: isset($data['latitude']) ? (float) $data['latitude'] : null,
            longitude: isset($data['longitude']) ? (float) $data['longitude'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return array_filter([
            'user_id' => $this->userId,
            'city' => $this->city,
            'district' => $this->district,
            'city_id' => $this->cityId,
            'district_id' => $this->districtId,
            'current_address' => $this->currentAddress,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
