<?php

namespace App\Features\Trips\Presentation\Http\Controllers;

use App\Features\Trips\Application\DTOs\CreateTripDTO;
use App\Features\Trips\Application\DTOs\UpdateTripDTO;
use App\Features\Trips\Application\Services\TripService;
use App\Features\Trips\Domain\Enums\TripStatus;
use App\Features\Trips\Presentation\Http\Requests\AssignTripShipmentRequest;
use App\Features\Trips\Presentation\Http\Requests\StoreTripRequest;
use App\Features\Trips\Presentation\Http\Requests\UpdateTripRequest;
use App\Features\Trips\Presentation\Http\Resources\TripResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TripController extends Controller
{
    public function __construct(
        private readonly TripService $tripService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return TripResource::collection($this->tripService->paginate($perPage, [
            'status' => TripStatus::tryFrom((string) $request->input('status')),
            'source_branch_id' => $request->integer('source_branch_id') ?: null,
            'destination_branch_id' => $request->integer('destination_branch_id') ?: null,
            'driver_user_id' => $request->integer('driver_user_id') ?: null,
        ]));
    }

    public function store(StoreTripRequest $request): JsonResponse
    {
        $trip = $this->tripService->create($request->user(), CreateTripDTO::toDto($request->validated()));

        return response()->json(['trip' => new TripResource($trip)], 201);
    }

    public function show(int $trip): JsonResponse
    {
        $entity = $this->tripService->find($trip);

        if ($entity === null) {
            abort(404);
        }

        return response()->json(['trip' => new TripResource($entity)]);
    }

    public function update(UpdateTripRequest $request, int $trip): JsonResponse
    {
        if ($this->tripService->find($trip) === null) {
            abort(404);
        }

        $updated = $this->tripService->update($request->user(), $trip, UpdateTripDTO::toDto($request->validated()));

        return response()->json(['trip' => new TripResource($updated)]);
    }

    public function destroy(Request $request, int $trip): JsonResponse
    {
        if ($this->tripService->find($trip) === null) {
            abort(404);
        }

        $this->tripService->delete($request->user(), $trip);

        return response()->json(['message' => 'Trip deleted.']);
    }

    public function assignShipment(AssignTripShipmentRequest $request, int $trip): JsonResponse
    {
        $entity = $this->tripService->assignShipment(
            $request->user(),
            $trip,
            (int) $request->validated('shipment_id'),
        );

        return response()->json(['trip' => new TripResource($entity)]);
    }

    public function unassignShipment(Request $request, int $trip, int $shipment): JsonResponse
    {
        $entity = $this->tripService->unassignShipment($request->user(), $trip, $shipment);

        return response()->json(['trip' => new TripResource($entity)]);
    }

    public function depart(Request $request, int $trip): JsonResponse
    {
        $entity = $this->tripService->depart($request->user(), $trip);

        return response()->json(['trip' => new TripResource($entity)]);
    }

    public function arrive(Request $request, int $trip): JsonResponse
    {
        $entity = $this->tripService->arrive($request->user(), $trip);

        return response()->json(['trip' => new TripResource($entity)]);
    }

    public function cancel(Request $request, int $trip): JsonResponse
    {
        $entity = $this->tripService->cancel($request->user(), $trip);

        return response()->json(['trip' => new TripResource($entity)]);
    }
}
