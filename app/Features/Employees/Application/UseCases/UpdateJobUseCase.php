<?php

namespace App\Features\Employees\Application\UseCases;

use App\Features\Employees\Application\DTOs\UpdateJobDTO;
use App\Features\Employees\Domain\Entities\JobEntity;
use App\Features\Employees\Domain\Repositories\JobRepositoryInterface;

class UpdateJobUseCase
{
    public function __construct(
        private readonly JobRepositoryInterface $jobs,
    ) {}

    public function execute(int $jobId, UpdateJobDTO $dto): JobEntity
    {
        return $this->jobs->update($jobId, $dto->toPersistenceArray());
    }
}
