<?php

namespace App\Features\Employees\Application\UseCases;

use App\Features\Employees\Application\DTOs\CreateJobDTO;
use App\Features\Employees\Domain\Entities\JobEntity;
use App\Features\Employees\Domain\Repositories\JobRepositoryInterface;

class CreateJobUseCase
{
    public function __construct(
        private readonly JobRepositoryInterface $jobs,
    ) {}

    public function execute(CreateJobDTO $dto): JobEntity
    {
        return $this->jobs->create($dto->toPersistenceArray());
    }
}
