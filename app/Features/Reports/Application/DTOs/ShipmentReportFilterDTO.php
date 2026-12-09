<?php

namespace App\Features\Reports\Application\DTOs;

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use Carbon\CarbonImmutable;
use DateTimeImmutable;

final readonly class ShipmentReportFilterDTO
{
    public function __construct(
        public ?DateTimeImmutable $from,
        public ?DateTimeImmutable $to,
        public ?ShipmentStatus $status,
        public ?int $branchId,
        public int $perPage = 15,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            from: isset($data['from']) ? CarbonImmutable::parse($data['from'])->startOfDay() : null,
            to: isset($data['to']) ? CarbonImmutable::parse($data['to'])->endOfDay() : null,
            status: isset($data['status']) ? ShipmentStatus::from($data['status']) : null,
            branchId: isset($data['branch_id']) ? (int) $data['branch_id'] : null,
            perPage: isset($data['per_page']) ? (int) $data['per_page'] : 15,
        );
    }
}
