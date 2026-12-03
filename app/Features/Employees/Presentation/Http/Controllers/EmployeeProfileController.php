<?php

namespace App\Features\Employees\Presentation\Http\Controllers;

use App\Features\Employees\Application\Services\EmployeeService;
use App\Features\Employees\Presentation\Http\Resources\EmployeeResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeProfileController extends Controller
{
    public function __construct(
        private readonly EmployeeService $employeeService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $employee = $this->employeeService->findByUserId($request->user()->id);

        if ($employee === null) {
            abort(404);
        }

        return response()->json(['employee' => new EmployeeResource($employee)]);
    }
}
