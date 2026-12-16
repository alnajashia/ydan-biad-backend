<?php

namespace App\Features\Locations\Application\DTOs;

final readonly class CreateDistrictDTO
{
    public function __construct(
        public int $cityId,
        public string $nameAr,
        public ?string $nameEn,
        public ?string $code = null,
        public ?float $deliveryPrice = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            cityId: (int) $data['city_id'],
            nameAr: $data['name_ar'],
            nameEn: $data['name_en'] ?? null,
            code: $data['code'] ?? null,
            deliveryPrice: isset($data['delivery_price']) ? (float) $data['delivery_price'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return array_filter([
            'city_id' => $this->cityId,
            'name_ar' => $this->nameAr,
            'name_en' => $this->nameEn,
            'code' => $this->code,
            'delivery_price' => $this->deliveryPrice,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
