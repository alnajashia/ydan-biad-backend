<?php

namespace App\Features\Employees\Application\DTOs;

final readonly class CreateJobDTO
{
    public function __construct(
        public string $name,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            name: $data['name'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return [
            'name' => $this->name,
        ];
    }
}
