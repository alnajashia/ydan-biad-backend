<?php

namespace App\Features\Employees\Application\UseCases;

use App\Features\Employees\Domain\Repositories\JobRepositoryInterface;
use Illuminate\Validation\ValidationException;

class DeleteJobUseCase
{
    public function __construct(
        private readonly JobRepositoryInterface $jobs,
    ) {}

    public function execute(int $jobId): bool
    {
        if ($this->jobs->countEmployees($jobId) > 0) {
            throw ValidationException::withMessages([
                'job' => ['لا يمكن حذف هذه الوظيفة لأنها مرتبطة بموظفين حاليين.'],
            ]);
        }

        return $this->jobs->delete($jobId);
    }
}
