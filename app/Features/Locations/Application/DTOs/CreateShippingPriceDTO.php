<?php

namespace App\Features\Locations\Application\DTOs;

final readonly class CreateShippingPriceDTO
{
    public function __construct(
        public int $sourceCityId,
        public int $destinationCityId,
        public float $pricePerKg,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            sourceCityId: (int) $data['source_city_id'],
            destinationCityId: (int) $data['destination_city_id'],
            pricePerKg: (float) $data['price_per_kg'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return array_filter([
            'source_city_id' => $this->sourceCityId,
            'destination_city_id' => $this->destinationCityId,
            'price_per_kg' => $this->pricePerKg,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
