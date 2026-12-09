<?php

namespace App\Features\Employees\Domain\Entities;

use DateTimeImmutable;

final readonly class JobEntity
{
    public function __construct(
        public ?int $id,
        public string $name,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {}
}
