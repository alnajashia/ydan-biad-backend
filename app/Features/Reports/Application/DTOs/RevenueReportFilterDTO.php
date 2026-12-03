<?php

namespace App\Features\Reports\Application\DTOs;

use App\Features\Reports\Domain\Enums\RevenueGroupBy;
use Carbon\CarbonImmutable;
use DateTimeImmutable;

final readonly class RevenueReportFilterDTO
{
    public function __construct(
        public RevenueGroupBy $groupBy,
        public DateTimeImmutable $from,
        public DateTimeImmutable $to,
    ) {}

    /**
     * Without an explicit range the report covers the current month.
     *
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        $now = CarbonImmutable::now();

        return new self(
            groupBy: isset($data['group_by']) ? RevenueGroupBy::from($data['group_by']) : RevenueGroupBy::Day,
            from: isset($data['from']) ? CarbonImmutable::parse($data['from'])->startOfDay() : $now->startOfMonth(),
            to: isset($data['to']) ? CarbonImmutable::parse($data['to'])->endOfDay() : $now->endOfDay(),
        );
    }
}
