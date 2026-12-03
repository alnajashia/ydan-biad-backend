<?php

namespace App\Features\Customers\Application\DTOs;

final readonly class CreateParcelDTO
{
    public function __construct(
        public string $typeCode,
        public ?string $description = null,
        public int $itemCount = 1,
        public float $weight = 1.0,
        public bool $isFragile = false,
        public bool $hasChemicals = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            typeCode: $data['type'] ?? $data['type_code'] ?? 'documents',
            description: $data['description'] ?? null,
            itemCount: max(1, (int) ($data['item_count'] ?? 1)),
            weight: max(0.1, (float) ($data['weight'] ?? 1.0)),
            isFragile: (bool) ($data['is_fragile'] ?? false),
            hasChemicals: (bool) ($data['has_chemicals'] ?? false),
        );
    }
}
