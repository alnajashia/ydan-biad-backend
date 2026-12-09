<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use Illuminate\Validation\ValidationException;

/**
 * Cancel a home delivery request: the shipment goes back to waiting at
 * the destination branch for pickup. Only possible while the request
 * is still active — once the courier has started the delivery
 * (out_for_delivery) the request can no longer be cancelled.
 *
 * Cancelling undoes the request completely: the address snapshot and
 * fee are cleared, and any delivery courier assignment made for the
 * cancelled delivery is released, so the shipment cannot reappear on
 * a courier's task list or be started for delivery by stale assignment.
 */
class CancelHomeDeliveryUseCase
{
    public function execute(Shipment $shipment): Shipment
    {
        if ($shipment->status !== ShipmentStatus::AwaitingDelivery
            || $shipment->home_delivery_requested_at === null) {
            throw ValidationException::withMessages([
                'shipment' => ['This shipment has no active home delivery request to cancel.'],
            ]);
        }

        $shipment->update([
            'status' => ShipmentStatus::ArrivedAtDestinationBranch,
            'delivery_address' => null,
            'delivery_fee' => null,
            'home_delivery_requested_at' => null,
            'delivery_courier_id' => null,
            'delivery_assigned_at' => null,
        ]);

        $shipment->trackingEvents()->create([
            'status' => ShipmentStatus::ArrivedAtDestinationBranch->value,
            'title' => 'تم إلغاء طلب التوصيل إلى المنزل',
            'description' => 'ألغى العميل طلب التوصيل وستبقى الشحنة بانتظار الاستلام من فرع الوجهة.',
            'occurred_at' => now(),
        ]);

        return $shipment->fresh(['parcels', 'schedule', 'trackingEvents', 'senderBranch', 'receiverBranch']);
    }
}
