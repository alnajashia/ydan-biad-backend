<?php

namespace App\Features\Locations\Application\DTOs;

final readonly class CreateShippingPriceDTO
{
    public function __construct(
        public int $sourceCityId,
        public int $destinationCityId,
        public float $price,
        public ?float $pricePerKg,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            sourceCityId: (int) $data['source_city_id'],
            destinationCityId: (int) $data['destination_city_id'],
            price: (float) $data['price'],
            pricePerKg: isset($data['price_per_kg']) ? (float) $data['price_per_kg'] : null,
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
            'price' => $this->price,
            'price_per_kg' => $this->pricePerKg,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
