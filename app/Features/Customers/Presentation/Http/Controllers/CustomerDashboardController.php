<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\Services\CustomerService;
use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerNotification;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Presentation\Http\Resources\CustomerResource;
use App\Features\Customers\Presentation\Http\Resources\ShipmentResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerDashboardController extends Controller
{
    public function __construct(
        private readonly CustomerService $customerService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $customer = $this->customerService->findOrCreateForUser($user->id);

        $baseQuery = Shipment::query()->where('customer_id', $customer->id);

        // Single GROUP BY query instead of 10 sequential COUNT(*) round-trips.
        $grouped = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $countFor = static fn (ShipmentStatus $status): int => (int) ($grouped[$status->value] ?? 0);

        $counts = [
            'awaiting_pickup' => $countFor(ShipmentStatus::AwaitingPickup),
            'to_source_branch' => $countFor(ShipmentStatus::ToSourceBranch),
            'at_source_branch' => $countFor(ShipmentStatus::AtSourceBranch),
            'in_transit' => $countFor(ShipmentStatus::InTransit),
            'at_destination_branch' => $countFor(ShipmentStatus::AtDestinationBranch),
            'out_for_delivery' => $countFor(ShipmentStatus::OutForDelivery),
            'delivered' => $countFor(ShipmentStatus::Delivered),
            'cancelled' => $countFor(ShipmentStatus::Cancelled),
            'on_hold' => $countFor(ShipmentStatus::OnHold),
            'total' => (int) $grouped->sum(),
        ];

        $latestShipments = (clone $baseQuery)
            ->with(['senderBranch', 'receiverBranch'])
            ->withCount('parcels')
            ->latest()
            ->limit(5)
            ->get();

        $unreadNotifications = CustomerNotification::query()
            ->where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'customer' => new CustomerResource($customer),
            'stats' => $counts,
            'unread_notifications' => $unreadNotifications,
            'latest_shipments' => ShipmentResource::collection($latestShipments),
        ]);
    }
}
