<?php

namespace App\Features\Reports\Domain\Entities;

final readonly class RevenuePointEntity
{
    public function __construct(
        public string $period,
        public int $shipments,
        public float $revenue,
    ) {}
}
