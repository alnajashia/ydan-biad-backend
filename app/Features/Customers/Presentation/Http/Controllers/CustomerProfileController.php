<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\DTOs\UpdateCustomerDTO;
use App\Features\Customers\Application\Services\CustomerService;
use App\Features\Customers\Presentation\Http\Requests\UpdateCustomerRequest;
use App\Features\Customers\Presentation\Http\Resources\CustomerResource;
use App\Features\Users\Infrastructure\Persistence\Mappers\UserMapper;
use App\Features\Users\Presentation\Http\Resources\UserResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerProfileController extends Controller
{
    public function __construct(
        private readonly CustomerService $customerService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $customer = $this->customerService->findOrCreateForUser($user->id);

        return response()->json([
            'user' => new UserResource(UserMapper::toEntity($user->load('customer'))),
            'customer' => new CustomerResource($customer),
        ]);
    }

    public function update(UpdateCustomerRequest $request): JsonResponse
    {
        $user = $request->user();
        $customer = $this->customerService->findOrCreateForUser($user->id);
        $updated = $this->customerService->update($customer->id, UpdateCustomerDTO::toDto($request->validated()));

        return response()->json([
            'customer' => new CustomerResource($updated),
            'message' => 'Profile updated successfully.',
        ]);
    }
}
