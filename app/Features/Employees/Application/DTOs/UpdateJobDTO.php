<?php

namespace App\Features\Employees\Application\DTOs;

final readonly class UpdateJobDTO
{
    public function __construct(
        public ?string $name = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return array_filter([
            'name' => $this->name,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
