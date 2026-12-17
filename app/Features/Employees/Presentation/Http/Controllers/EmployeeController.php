<?php

namespace App\Features\Employees\Presentation\Http\Controllers;

use App\Features\Employees\Application\DTOs\CreateEmployeeDTO;
use App\Features\Employees\Application\DTOs\UpdateEmployeeDTO;
use App\Features\Employees\Application\Services\EmployeeService;
use App\Features\Employees\Presentation\Http\Requests\StoreEmployeeRequest;
use App\Features\Employees\Presentation\Http\Requests\UpdateEmployeeRequest;
use App\Features\Employees\Presentation\Http\Resources\EmployeeResource;
use App\Features\Users\Presentation\Http\Controllers\Concerns\GuardsStaffPersonalData;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EmployeeController extends Controller
{
    use GuardsStaffPersonalData;

    public function __construct(
        private readonly EmployeeService $employeeService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $branchId = $request->integer('branch_id') ?: null;

        return EmployeeResource::collection($this->employeeService->paginate($request->user(), $perPage, $branchId));
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $employee = $this->employeeService->create($request->user(), CreateEmployeeDTO::toDto($request->validated()));

        return response()->json(['employee' => new EmployeeResource($employee)], 201);
    }

    public function show(Request $request, int $employee): JsonResponse
    {
        $entity = $this->employeeService->find($request->user(), $employee);

        if ($entity === null) {
            abort(404);
        }

        return response()->json(['employee' => new EmployeeResource($entity)]);
    }

    public function update(UpdateEmployeeRequest $request, int $employee): JsonResponse
    {
        $entity = $this->employeeService->find($request->user(), $employee);

        if ($entity === null) {
            abort(404);
        }

        $this->guardStaffPersonalEdit($request, $entity->userId);

        $updated = $this->employeeService->update($request->user(), $employee, UpdateEmployeeDTO::toDto($request->validated()));

        return response()->json(['employee' => new EmployeeResource($updated)]);
    }

    public function destroy(Request $request, int $employee): JsonResponse
    {
        $entity = $this->employeeService->find($request->user(), $employee);

        if ($entity === null) {
            abort(404);
        }

        $this->employeeService->delete($employee);

        return response()->json(['message' => 'Employee deleted.']);
    }
}
