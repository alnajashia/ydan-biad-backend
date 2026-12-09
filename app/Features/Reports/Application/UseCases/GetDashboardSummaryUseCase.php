<?php

namespace App\Features\Reports\Application\UseCases;

use App\Features\Reports\Domain\Entities\DashboardSummaryEntity;
use App\Features\Reports\Domain\Repositories\ReportRepositoryInterface;

class GetDashboardSummaryUseCase
{
    public function __construct(
        private readonly ReportRepositoryInterface $reports,
    ) {}

    public function execute(): DashboardSummaryEntity
    {
        return $this->reports->dashboardSummary();
    }
}
