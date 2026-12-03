<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Application\DTOs\CreateBranchDTO;
use App\Features\Locations\Domain\Entities\BranchEntity;
use App\Features\Locations\Domain\Repositories\BranchRepositoryInterface;

class CreateBranchUseCase
{
    public function __construct(
        private readonly BranchRepositoryInterface $branches,
    ) {}

    public function execute(CreateBranchDTO $dto): BranchEntity
    {
        return $this->branches->create($dto->toPersistenceArray());
    }
}
