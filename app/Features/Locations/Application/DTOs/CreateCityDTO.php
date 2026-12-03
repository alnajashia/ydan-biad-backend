<?php

namespace App\Features\Locations\Application\DTOs;

final readonly class CreateCityDTO
{
    public function __construct(
        public string $nameAr,
        public string $nameEn,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            nameAr: $data['name_ar'],
            nameEn: $data['name_en'],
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
        ];
    }
}
