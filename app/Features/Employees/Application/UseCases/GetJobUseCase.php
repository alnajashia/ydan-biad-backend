<?php

namespace App\Features\Employees\Application\UseCases;

use App\Features\Employees\Domain\Entities\JobEntity;
use App\Features\Employees\Domain\Repositories\JobRepositoryInterface;

class GetJobUseCase
{
    public function __construct(
        private readonly JobRepositoryInterface $jobs,
    ) {}

    public function execute(int $jobId): ?JobEntity
    {
        return $this->jobs->findById($jobId);
    }
}
