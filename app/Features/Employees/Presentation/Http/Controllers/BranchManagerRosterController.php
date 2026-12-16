<?php

namespace App\Features\Employees\Presentation\Http\Controllers;

use App\Features\Employees\Application\UseCases\ListBranchManagerCouriersUseCase;
use App\Features\Employees\Application\UseCases\ListBranchManagerDriversUseCase;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Branch-manager console rosters: active couriers for the assignment
 * dropdowns and active drivers (with their vehicles) for the trip
 * form, so no form ever asks for a raw courier, driver, or vehicle
 * ID.
 */
class BranchManagerRosterController extends Controller
{
    public function __construct(
        private readonly ListBranchManagerCouriersUseCase $listCouriers,
        private readonly ListBranchManagerDriversUseCase $listDrivers,
    ) {}

    public function couriers(): JsonResponse
    {
        return response()->json(['couriers' => $this->listCouriers->execute()]);
    }

    public function drivers(): JsonResponse
    {
        return response()->json(['drivers' => $this->listDrivers->execute()]);
    }
}
