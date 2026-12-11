<?php

namespace App\Features\Locations\Application\DTOs;

final readonly class CreateCityDTO
{
    public function __construct(
        public string $nameAr,
        public string $nameEn,
        public ?string $code = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            nameAr: $data['name_ar'],
            nameEn: $data['name_en'],
            code: $data['code'] ?? null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return [
            'name_ar' => $this->nameAr,
            'name_en' => $this->nameEn,
            'code' => $this->code,
        ];
    }
}
