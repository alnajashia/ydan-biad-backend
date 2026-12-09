<?php

namespace App\Features\Employees\Application\UseCases;

use App\Features\Employees\Domain\Entities\JobEntity;
use App\Features\Employees\Domain\Repositories\JobRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListJobsUseCase
{
    public function __construct(
        private readonly JobRepositoryInterface $jobs,
    ) {}

    /**
     * @return LengthAwarePaginator<int, JobEntity>
     */
    public function execute(int $perPage = 15): LengthAwarePaginator
    {
        return $this->jobs->paginate($perPage);
    }
}
