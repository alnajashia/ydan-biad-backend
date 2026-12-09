<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Domain\Entities\BranchEntity;
use App\Features\Locations\Domain\Repositories\BranchRepositoryInterface;

class GetBranchUseCase
{
    public function __construct(
        private readonly BranchRepositoryInterface $branches,
    ) {}

    public function execute(int $id): ?BranchEntity
    {
        return $this->branches->findById($id);
    }
}
