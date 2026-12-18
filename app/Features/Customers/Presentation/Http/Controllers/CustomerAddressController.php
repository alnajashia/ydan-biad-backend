<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\DTOs\CreateCustomerAddressDTO;
use App\Features\Customers\Application\Services\CustomerAddressService;
use App\Features\Customers\Presentation\Http\Requests\StoreCustomerAddressRequest;
use App\Features\Customers\Presentation\Http\Resources\CustomerAddressResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerAddressController extends Controller
{
    public function __construct(
        private readonly CustomerAddressService $addressService,
    ) {}

    /**
     * The customer's saved address as a list (kept for client
     * compatibility): it now holds at most one address.
     */
    public function index(Request $request): JsonResponse
    {
        $addresses = $this->addressService->listForUser($request->user()->id);

        return response()->json([
            'data' => CustomerAddressResource::collection($addresses),
        ]);
    }

    /**
     * Store the customer's one saved address. When an address
     * already exists it is replaced in place (upsert, same id) —
     * a second address is never created. 201 is returned either
     * way, as before, so existing clients keep working.
     */
    public function store(StoreCustomerAddressRequest $request): JsonResponse
    {
        $address = $this->addressService->createForUser(
            $request->user()->id,
            CreateCustomerAddressDTO::toDto($request->validated()),
        );

        return response()->json([
            'address' => new CustomerAddressResource($address),
        ], 201);
    }

    public function update(StoreCustomerAddressRequest $request, int $address): JsonResponse
    {
        $updated = $this->addressService->updateForUser(
            $request->user()->id,
            $address,
            $request->validated(),
        );

        if ($updated === null) {
            abort(404);
        }

        return response()->json([
            'address' => new CustomerAddressResource($updated),
        ]);
    }

    public function destroy(Request $request, int $address): JsonResponse
    {
        $deleted = $this->addressService->deleteForUser($request->user()->id, $address);

        if (! $deleted) {
            abort(404);
        }

        return response()->json(['message' => 'Address deleted.']);
    }
}
