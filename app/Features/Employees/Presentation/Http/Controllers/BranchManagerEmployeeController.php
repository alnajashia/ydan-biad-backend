<?php

namespace App\Features\Employees\Presentation\Http\Controllers;

use App\Features\Employees\Application\UseCases\CreateBranchEmployeeUseCase;
use App\Features\Employees\Infrastructure\Persistence\Models\Job;
use App\Features\Employees\Presentation\Http\Requests\StoreBranchEmployeeRequest;
use App\Features\Employees\Presentation\Http\Resources\EmployeeResource;
use App\Features\Locations\Infrastructure\Persistence\Support\BranchManagerSynchronizer;
use App\Features\Users\Presentation\Http\Resources\UserResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Branch-manager console: create an employee of the manager's own
 * branch in one step (account + profile), and the job catalog for
 * the creation form's dropdown. The «مدير فرع» job is excluded from
 * the catalog here because a manager cannot appoint another manager.
 */
class BranchManagerEmployeeController extends Controller
{
    public function __construct(
        private readonly CreateBranchEmployeeUseCase $createBranchEmployee,
    ) {}

    public function store(StoreBranchEmployeeRequest $request): JsonResponse
    {
        $result = $this->createBranchEmployee->execute($request->user(), $request->validated());

        return response()->json([
            'employee' => new EmployeeResource($result['employee']),
            'user' => new UserResource($result['user']),
        ], 201);
    }

    public function jobs(): JsonResponse
    {
        $jobs = Job::query()
            ->where('name', '!=', BranchManagerSynchronizer::MANAGER_JOB_NAME)
            ->orderBy('name')
            ->get()
            ->map(fn (Job $job): array => [
                'id' => $job->id,
                'name' => $job->name,
                'created_at' => $job->created_at?->format(DATE_ATOM),
                'updated_at' => $job->updated_at?->format(DATE_ATOM),
            ]);

        return response()->json(['jobs' => $jobs]);
    }
}
