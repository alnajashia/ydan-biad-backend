<?php

namespace App\Features\Locations\Application\DTOs;

final readonly class UpdateDistrictDTO
{
    public function __construct(
        public ?int $cityId = null,
        public ?string $nameAr = null,
        public ?string $nameEn = null,
        public ?string $code = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            cityId: isset($data['city_id']) ? (int) $data['city_id'] : null,
            nameAr: $data['name_ar'] ?? null,
            nameEn: $data['name_en'] ?? null,
            code: $data['code'] ?? null,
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
        ], static fn (mixed $v): bool => $v !== null);
    }
}
