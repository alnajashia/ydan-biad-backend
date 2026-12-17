<?php

namespace App\Features\Locations\Presentation\Http\Controllers;

use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Customers\Domain\Enums\ShipmentVisibility;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\District;
use App\Features\Locations\Application\DTOs\CreateBranchDTO;
use App\Features\Locations\Application\DTOs\UpdateBranchDTO;
use App\Features\Locations\Application\Services\BranchService;
use App\Features\Locations\Presentation\Http\Requests\StoreBranchRequest;
use App\Features\Locations\Presentation\Http\Requests\UpdateBranchRequest;
use App\Features\Locations\Presentation\Http\Resources\BranchResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rules\Enum;

class BranchController extends Controller
{
    public function __construct(
        private readonly BranchService $branchService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $cityId = $request->integer('city_id') ?: null;
        $status = $request->filled('status') ? BranchStatus::tryFrom((string) $request->input('status')) : null;

        return BranchResource::collection($this->branchService->paginate($perPage, $cityId, $status));
    }

    public function store(StoreBranchRequest $request): JsonResponse
    {
        $branch = $this->branchService->create(CreateBranchDTO::toDto($request->validated()));

        // Creating a branch where neither the district nor the city
        // has a delivery price is allowed; the intra-city fee then
        // defaults to zero until the admin sets a price.
        $districtPrice = $branch->districtId !== null
            ? District::query()->whereKey($branch->districtId)->value('delivery_price')
            : null;
        $cityPrice = City::query()->whereKey($branch->cityId)->value('delivery_price');

        return response()->json([
            'branch' => new BranchResource($branch),
            'warning' => $districtPrice === null && $cityPrice === null
                ? 'لا يوجد سعر توصيل داخل المدينة لهذه المديرية أو المدينة، وسيُعتمد سعر التوصيل صفراً حتى يتم إدخاله.'
                : null,
        ], 201);
    }

    public function show(int $branch): JsonResponse
    {
        $entity = $this->branchService->find($branch);

        if ($entity === null) {
            abort(404);
        }

        return response()->json(['branch' => new BranchResource($entity)]);
    }

    public function update(UpdateBranchRequest $request, int $branch): JsonResponse
    {
        $entity = $this->branchService->find($branch);

        if ($entity === null) {
            abort(404);
        }

        $updated = $this->branchService->update($branch, UpdateBranchDTO::toDto($request->validated()));

        return response()->json(['branch' => new BranchResource($updated)]);
    }

    /**
     * PATCH /api/admin/branches/{id}/visibility — set how much of
     * the shipment network this branch's staff may see
     * (all / own / warehouse / district).
     */
    public function updateVisibility(Request $request, int $branch): JsonResponse
    {
        $validated = $request->validate([
            'shipment_visibility' => ['required', new Enum(ShipmentVisibility::class)],
        ]);

        $model = Branch::query()->find($branch);

        if ($model === null) {
            abort(404);
        }

        $model->update(['shipment_visibility' => $validated['shipment_visibility']]);

        return response()->json([
            'branch' => new BranchResource($this->branchService->find($branch)),
        ]);
    }

    public function destroy(int $branch): JsonResponse
    {
        $entity = $this->branchService->find($branch);

        if ($entity === null) {
            abort(404);
        }

        $this->branchService->delete($branch);

        return response()->json(['message' => 'Branch deleted.']);
    }
}
