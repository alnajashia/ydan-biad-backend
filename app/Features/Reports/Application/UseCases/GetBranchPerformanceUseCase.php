<?php

namespace App\Features\Reports\Application\UseCases;

use App\Features\Reports\Domain\Entities\BranchPerformanceEntity;
use App\Features\Reports\Domain\Repositories\ReportRepositoryInterface;

class GetBranchPerformanceUseCase
{
    public function __construct(
        private readonly ReportRepositoryInterface $reports,
    ) {}

    /**
     * @return list<BranchPerformanceEntity>
     */
    public function execute(): array
    {
        return $this->reports->branchPerformance();
    }
}
