<?php

namespace App\Features\Fleet\Presentation\Http\Controllers;

use App\Features\Fleet\Application\Services\VehicleService;
use App\Features\Fleet\Presentation\Http\Resources\VehicleResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverVehicleController extends Controller
{
    public function __construct(
        private readonly VehicleService $vehicleService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $vehicles = $this->vehicleService->listForDriver($request->user()->id);

        return response()->json(['vehicles' => VehicleResource::collection($vehicles)]);
    }
}
