<?php

namespace App\Features\Reports\Application\UseCases;

use App\Features\Reports\Application\DTOs\RevenueReportFilterDTO;
use App\Features\Reports\Domain\Entities\RevenuePointEntity;
use App\Features\Reports\Domain\Repositories\ReportRepositoryInterface;

class GetRevenueReportUseCase
{
    public function __construct(
        private readonly ReportRepositoryInterface $reports,
    ) {}

    /**
     * @return list<RevenuePointEntity>
     */
    public function execute(RevenueReportFilterDTO $filter): array
    {
        return $this->reports->revenueSeries($filter);
    }
}
