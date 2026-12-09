<?php

namespace App\Features\Locations\Application\DTOs;

final readonly class UpdateShippingPriceDTO
{
    public function __construct(
        public ?int $sourceCityId = null,
        public ?int $destinationCityId = null,
        public ?float $price = null,
        public ?float $pricePerKg = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            sourceCityId: isset($data['source_city_id']) ? (int) $data['source_city_id'] : null,
            destinationCityId: isset($data['destination_city_id']) ? (int) $data['destination_city_id'] : null,
            price: isset($data['price']) ? (float) $data['price'] : null,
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
