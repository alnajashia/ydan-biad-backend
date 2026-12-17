<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\DTOs\CreateShipmentDTO;
use App\Features\Customers\Application\UseCases\BulkTransferShipmentsToWarehouseUseCase;
use App\Features\Customers\Application\UseCases\CreateEmployeeShipmentUseCase;
use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Presentation\Http\Requests\BulkTransferShipmentsRequest;
use App\Features\Customers\Presentation\Http\Requests\StoreEmployeeShipmentRequest;
use App\Features\Customers\Presentation\Http\Resources\EmployeeShipmentResource;
use App\Features\Customers\Presentation\Http\Resources\ShipmentResource;
use App\Features\Customers\Presentation\Http\Resources\WarehouseTransferResource;
use App\Features\Employees\Domain\Entities\EmployeeEntity;
use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Branch employee shipment operations (the employee console): search
 * and inspect the shipments that touch my branch, transfer held
 * shipments into the warehouse, and create shipments at the counter
 * for walk-in customers. Visibility follows my branch's
 * shipment_visibility setting (all / own / warehouse / district,
 * default own = sender or receiver side is my branch); anything
 * outside it is invisible (404 on detail).
 */
class EmployeeShipmentController extends Controller
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
        private readonly BulkTransferShipmentsToWarehouseUseCase $transferToWarehouse,
        private readonly CreateEmployeeShipmentUseCase $createShipment,
    ) {}

    public function search(Request $request): JsonResponse
    {
        $employee = $this->employeeFor($request->user());
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('q')->trim()->toString();

        $baseQuery = $this->branchShipmentsQuery($employee->branchId);

        $counts = ['all' => (clone $baseQuery)->count()];
        foreach (ShipmentStatus::cases() as $case) {
            $counts[$case->value] = (clone $baseQuery)->where('status', $case)->count();
        }

        $query = (clone $baseQuery)
            ->with(['senderBranch', 'receiverBranch', 'schedule'])
            ->withCount('parcels')
            ->latest();

        if ($status !== '' && ShipmentStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('tracking_number', 'like', "%{$search}%")
                    ->orWhere('recipient_phone', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhereHas('customer.user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('phone', 'like', "%{$search}%");
                    });
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => ShipmentResource::collection($paginator->items()),
            'counts' => $counts,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, int $shipment): JsonResponse
    {
        $employee = $this->employeeFor($request->user());

        $model = $this->branchShipmentsQuery($employee->branchId)
            ->where('id', $shipment)
            ->with([
                'parcels', 'schedule', 'trackingEvents',
                'senderBranch', 'receiverBranch',
                'customer.user', 'customer.cityRef', 'customer.districtRef', 'verifications',
            ])
            ->first();

        if ($model === null) {
            abort(404);
        }

        return response()->json(['shipment' => new EmployeeShipmentResource($model)]);
    }

    /**
     * Step 1 of 2: initiate the transfer of one held shipment to the
     * warehouse. The shipment stays at_branch until the warehouse keeper
     * confirms; the keeper is notified once for this transfer.
     */
    public function transferToWarehouse(Request $request, int $shipment): JsonResponse
    {
        $model = Shipment::query()->find($shipment);

        if ($model === null) {
            abort(404);
        }

        $transfers = $this->transferToWarehouse->execute($request->user(), [$model->id]);
        $transfer = $transfers[0];

        return response()->json([
            'message' => 'Warehouse transfer initiated. Awaiting keeper confirmation.',
            'warehouse_transfer' => new WarehouseTransferResource($transfer),
            'shipment' => new ShipmentResource($transfer->shipment),
        ]);
    }

    /**
     * Step 1 of 2, in bulk: initiate transfers for several held shipments
     * at once; the keeper receives ONE notification for the whole batch.
     */
    public function bulkTransferToWarehouse(BulkTransferShipmentsRequest $request): JsonResponse
    {
        $transfers = $this->transferToWarehouse->execute(
            $request->user(),
            $request->validated('shipment_ids'),
        );

        return response()->json([
            'message' => 'Warehouse transfers initiated. Awaiting keeper confirmation.',
            'warehouse_transfers' => WarehouseTransferResource::collection($transfers),
            'count' => count($transfers),
        ]);
    }

    public function store(StoreEmployeeShipmentRequest $request): JsonResponse
    {
        $shipment = $this->createShipment->execute(
            $request->user(),
            $request->integer('customer_id'),
            CreateShipmentDTO::toDto($request->validated()),
        );

        return response()->json([
            'shipment' => new ShipmentResource($shipment),
            'message' => 'Shipment created successfully.',
        ], 201);
    }

    /**
     * Shipments visible to the given branch under its
     * shipment_visibility setting. A missing branch row (employee
     * pointing at a deleted branch) sees nothing.
     *
     * @return Builder<Shipment>
     */
    private function branchShipmentsQuery(int $branchId): Builder
    {
        $branch = Branch::query()->find($branchId);

        if ($branch === null) {
            return Shipment::query()->whereRaw('1 = 0');
        }

        return Shipment::query()->visibleToBranch($branch);
    }

    private function employeeFor(User $user): EmployeeEntity
    {
        $employee = $this->employees->findByUserId($user->id);

        if ($employee === null) {
            abort(403, 'This action is unauthorized.');
        }

        return $employee;
    }
}
