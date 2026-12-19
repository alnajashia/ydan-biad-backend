<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Infrastructure\Persistence\Models\CustomerNotification;
use App\Features\Customers\Presentation\Http\Resources\CustomerNotificationResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $search = $request->string('q')->trim()->toString();

        $query = CustomerNotification::query()
            ->with('shipment:id,tracking_number')
            ->where('user_id', $request->user()->id)
            ->latest();

        if ($request->has('is_read')) {
            $query->where('is_read', $request->boolean('is_read'));
        }

        if ($search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp): void {
                $q->where('title', $likeOp, "%{$search}%")
                    ->orWhere('body', $likeOp, "%{$search}%")
                    ->orWhereHas('shipment', fn ($shipmentQuery) => $shipmentQuery
                        ->where('tracking_number', $likeOp, "%{$search}%"));
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => CustomerNotificationResource::collection($paginator->items()),
            'unread_count' => CustomerNotification::query()
                ->where('user_id', $request->user()->id)
                ->where('is_read', false)
                ->count(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function markRead(Request $request, int $notification): JsonResponse
    {
        $model = CustomerNotification::query()
            ->where('id', $notification)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($model === null) {
            abort(404);
        }

        $model->update(['is_read' => true, 'read_at' => now()]);
        $model->load('shipment:id,tracking_number');

        return response()->json([
            'notification' => new CustomerNotificationResource($model),
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        CustomerNotification::query()
            ->where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read.']);
    }
}
