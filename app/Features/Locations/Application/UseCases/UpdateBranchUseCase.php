<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Application\DTOs\UpdateBranchDTO;
use App\Features\Locations\Domain\Entities\BranchEntity;
use App\Features\Locations\Domain\Repositories\BranchRepositoryInterface;

class UpdateBranchUseCase
{
    public function __construct(
        private readonly BranchRepositoryInterface $branches,
    ) {}

    public function execute(int $branchId, UpdateBranchDTO $dto): BranchEntity
    {
        return $this->branches->update($branchId, $dto->toPersistenceArray());
    }
}
