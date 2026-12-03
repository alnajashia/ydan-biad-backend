<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\DTOs\CreateCustomerDTO;
use App\Features\Customers\Application\DTOs\UpdateCustomerDTO;
use App\Features\Customers\Application\Services\CustomerService;
use App\Features\Customers\Presentation\Http\Requests\StoreCustomerRequest;
use App\Features\Customers\Presentation\Http\Requests\UpdateCustomerRequest;
use App\Features\Customers\Presentation\Http\Resources\CustomerResource;
use App\Features\Users\Domain\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerService $customerService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        if ($user->role !== UserRole::Admin && $user->role !== UserRole::Employee) {
            abort(403, 'This action is unauthorized.');
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return CustomerResource::collection($this->customerService->paginate($perPage));
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if ($user->role !== UserRole::Admin && (int) $validated['user_id'] !== (int) $user->id) {
            abort(403, 'This action is unauthorized.');
        }

        $customer = $this->customerService->create(CreateCustomerDTO::toDto($validated));

        return response()->json(['customer' => new CustomerResource($customer)], 201);
    }

    public function show(Request $request, int $customer): JsonResponse
    {
        $entity = $this->customerService->find($customer);

        if ($entity === null) {
            abort(404);
        }

        $user = $request->user();
        if ($user->role !== UserRole::Admin && $user->role !== UserRole::Employee && $entity->userId !== $user->id) {
            abort(403, 'This action is unauthorized.');
        }

        return response()->json(['customer' => new CustomerResource($entity)]);
    }

    public function update(UpdateCustomerRequest $request, int $customer): JsonResponse
    {
        $entity = $this->customerService->find($customer);

        if ($entity === null) {
            abort(404);
        }

        $user = $request->user();
        if ($user->role !== UserRole::Admin && $entity->userId !== $user->id) {
            abort(403, 'This action is unauthorized.');
        }

        $updated = $this->customerService->update($customer, UpdateCustomerDTO::toDto($request->validated()));

        return response()->json(['customer' => new CustomerResource($updated)]);
    }

    public function destroy(Request $request, int $customer): JsonResponse
    {
        $entity = $this->customerService->find($customer);

        if ($entity === null) {
            abort(404);
        }

        if ($request->user()->role !== UserRole::Admin) {
            abort(403, 'This action is unauthorized.');
        }

        $this->customerService->delete($customer);

        return response()->json(['message' => 'Customer deleted.']);
    }
}
