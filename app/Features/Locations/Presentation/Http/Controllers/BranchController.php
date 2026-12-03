<?php

namespace App\Features\Locations\Presentation\Http\Controllers;

use App\Features\Customers\Domain\Enums\BranchStatus;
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

        return response()->json(['branch' => new BranchResource($branch)], 201);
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
