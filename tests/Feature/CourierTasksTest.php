<?php

use App\Features\Customers\Domain\Enums\VerificationType;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * A shipment between the shared trips branches, with one parcel and —
 * while it is still pending — the sender's pickup verification code.
 */
function courierTaskShipment(
    Branch $source,
    Branch $destination,
    string $status = 'awaiting_pickup',
    ?string $pickupCode = '654321',
    ?Carbon $pickupCodeExpiresAt = null,
): Shipment {
    $shipment = tripsShipment($source, $destination, $status);

    $shipment->update([
        'pickup_person' => 'أحمد علي',
        'pickup_address' => 'صنعاء - شارع الزبيري، جوار الجامعة',
        'pickup_latitude' => 15.3694,
        'pickup_longitude' => 44.1910,
    ]);

    $shipment->parcels()->create([
        'type_code' => 'documents',
        'description' => 'ملفات جامعية',
        'item_count' => 2,
        'weight' => 1.5,
    ]);

    if ($pickupCode !== null) {
        $shipment->verifications()->create([
            'verification_type' => VerificationType::PickupFromCustomer,
            'code' => $pickupCode,
            'recipient_phone' => '777999888',
            'expires_at' => $pickupCodeExpiresAt ?? now()->addDays(3),
        ]);
    }

    return $shipment;
}

function courierDeliveryCodeFor(Shipment $shipment, string $code = '112233'): string
{
    $shipment->verifications()->create([
        'verification_type' => VerificationType::DeliveryToRecipient,
        'code' => $code,
        'recipient_phone' => $shipment->recipient_phone,
        'expires_at' => now()->addDays(7),
    ]);

    return $code;
}

/*
|--------------------------------------------------------------------------
| Pickup courier assignment
|--------------------------------------------------------------------------
*/

test('an admin can assign a pickup courier to a pending shipment', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());
    $courier = User::factory()->courier()->create();

    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/shipments/{$shipment->id}/assign-pickup-courier", [
        'user_id' => $courier->id,
    ])->assertOk()
        ->assertJsonPath('shipment.pickup_courier_id', $courier->id);

    $shipment->refresh();
    expect($shipment->pickup_courier_id)->toBe($courier->id)
        ->and($shipment->pickup_assigned_at)->not->toBeNull();
});

test('a sender branch employee can assign a pickup courier', function () {
    $source = tripsSourceBranch();
    $shipment = courierTaskShipment($source, tripsDestinationBranch());
    $courier = User::factory()->courier()->create();

    Sanctum::actingAs(tripsEmployeeFor($source));

    $this->postJson("/api/shipments/{$shipment->id}/assign-pickup-courier", [
        'user_id' => $courier->id,
    ])->assertOk();

    expect($shipment->refresh()->pickup_courier_id)->toBe($courier->id);
});

test('an employee of another branch cannot assign a pickup courier', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());
    $courier = User::factory()->courier()->create();

    Sanctum::actingAs(tripsEmployeeFor(tripsThirdBranch()));

    $this->postJson("/api/shipments/{$shipment->id}/assign-pickup-courier", [
        'user_id' => $courier->id,
    ])->assertForbidden();
});

test('a pickup courier can only be assigned while the shipment awaits pickup', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch(), 'at_source_branch', null);
    $courier = User::factory()->courier()->create();

    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/shipments/{$shipment->id}/assign-pickup-courier", [
        'user_id' => $courier->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('shipment');
});

test('the assigned pickup user must hold the courier role', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());
    $notACourier = User::factory()->driver()->create();

    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/shipments/{$shipment->id}/assign-pickup-courier", [
        'user_id' => $notACourier->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('user_id');
});

test('assigning a missing user or to a missing shipment fails cleanly', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());

    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/shipments/{$shipment->id}/assign-pickup-courier", [
        'user_id' => 99999,
    ])->assertUnprocessable()->assertJsonValidationErrors('user_id');

    $courier = User::factory()->courier()->create();
    $this->postJson('/api/shipments/99999/assign-pickup-courier', [
        'user_id' => $courier->id,
    ])->assertNotFound();
});

test('couriers and customers cannot assign couriers', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());
    $courier = User::factory()->courier()->create();

    Sanctum::actingAs($courier);
    $this->postJson("/api/shipments/{$shipment->id}/assign-pickup-courier", [
        'user_id' => $courier->id,
    ])->assertForbidden();

    Sanctum::actingAs(User::factory()->create());
    $this->postJson("/api/shipments/{$shipment->id}/assign-pickup-courier", [
        'user_id' => $courier->id,
    ])->assertForbidden();
});

/*
|--------------------------------------------------------------------------
| Delivery courier assignment
|--------------------------------------------------------------------------
*/

test('an admin can assign a delivery courier once the shipment is at the destination branch', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch(), 'at_destination_branch', null);
    $courier = User::factory()->courier()->create();

    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/shipments/{$shipment->id}/assign-delivery-courier", [
        'user_id' => $courier->id,
    ])->assertOk()
        ->assertJsonPath('shipment.delivery_courier_id', $courier->id);

    $shipment->refresh();
    expect($shipment->delivery_courier_id)->toBe($courier->id)
        ->and($shipment->delivery_assigned_at)->not->toBeNull();
});

test('a delivery courier can also be assigned while the shipment awaits delivery', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch(), 'at_destination_branch', null);
    $courier = User::factory()->courier()->create();

    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/shipments/{$shipment->id}/assign-delivery-courier", [
        'user_id' => $courier->id,
    ])->assertOk();
});

test('a destination branch employee can assign a delivery courier, a source branch employee cannot', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $shipment = courierTaskShipment($source, $destination, 'at_destination_branch', null);
    $courier = User::factory()->courier()->create();

    Sanctum::actingAs(tripsEmployeeFor($source));
    $this->postJson("/api/shipments/{$shipment->id}/assign-delivery-courier", [
        'user_id' => $courier->id,
    ])->assertForbidden();

    Sanctum::actingAs(tripsEmployeeFor($destination));
    $this->postJson("/api/shipments/{$shipment->id}/assign-delivery-courier", [
        'user_id' => $courier->id,
    ])->assertOk();

    expect($shipment->refresh()->delivery_courier_id)->toBe($courier->id);
});

test('a delivery courier cannot be assigned before the shipment reaches the destination', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch(), 'awaiting_pickup');
    $courier = User::factory()->courier()->create();

    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/shipments/{$shipment->id}/assign-delivery-courier", [
        'user_id' => $courier->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('shipment');
});

test('the assigned delivery user must hold the courier role', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch(), 'at_destination_branch', null);
    $notACourier = User::factory()->employee()->create();

    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/shipments/{$shipment->id}/assign-delivery-courier", [
        'user_id' => $notACourier->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('user_id');
});

/*
|--------------------------------------------------------------------------
| Courier task list & detail scoping
|--------------------------------------------------------------------------
*/

test('a courier sees only their own pickup and delivery tasks with kinds and counts', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $courier = User::factory()->courier()->create();
    $otherCourier = User::factory()->courier()->create();

    $pickup = courierTaskShipment($source, $destination);
    $pickup->update(['pickup_courier_id' => $courier->id, 'pickup_assigned_at' => now()]);

    $delivery = courierTaskShipment($source, $destination, 'at_destination_branch', null);
    $delivery->update(['delivery_courier_id' => $courier->id, 'delivery_assigned_at' => now()]);

    $foreign = courierTaskShipment($source, $destination, 'awaiting_pickup', '111111');
    $foreign->update(['pickup_courier_id' => $otherCourier->id, 'pickup_assigned_at' => now()]);

    $unassigned = courierTaskShipment($source, $destination, 'awaiting_pickup', '222222');

    Sanctum::actingAs($courier);

    $response = $this->getJson('/api/courier/tasks')
        ->assertOk()
        ->assertJsonPath('counts.pickup', 1)
        ->assertJsonPath('counts.delivery', 1)
        ->assertJsonPath('counts.all', 2)
        ->assertJsonPath('meta.total', 2);

    $kinds = collect($response->json('data'))->mapWithKeys(
        fn (array $row) => [$row['id'] => $row['task_kind']],
    );
    expect($kinds[$pickup->id])->toBe('pickup')
        ->and($kinds[$delivery->id])->toBe('delivery')
        ->and($kinds->has($foreign->id))->toBeFalse()
        ->and($kinds->has($unassigned->id))->toBeFalse();

    Sanctum::actingAs($otherCourier);
    $this->getJson('/api/courier/tasks')
        ->assertOk()
        ->assertJsonPath('counts.all', 1)
        ->assertJsonPath('meta.total', 1);
});

test('courier tasks can be filtered by kind and by status', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $courier = User::factory()->courier()->create();

    $pickup = courierTaskShipment($source, $destination);
    $pickup->update(['pickup_courier_id' => $courier->id, 'pickup_assigned_at' => now()]);

    $delivery = courierTaskShipment($source, $destination, 'out_for_delivery', null);
    $delivery->update(['delivery_courier_id' => $courier->id, 'delivery_assigned_at' => now()]);

    Sanctum::actingAs($courier);

    $this->getJson('/api/courier/tasks?kind=pickup')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $pickup->id)
        ->assertJsonPath('data.0.task_kind', 'pickup');

    $this->getJson('/api/courier/tasks?kind=delivery')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $delivery->id)
        ->assertJsonPath('data.0.task_kind', 'delivery');

    $this->getJson('/api/courier/tasks?status=out_for_delivery')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $delivery->id);
});

test('a courier can read their own task detail with parcels and pickup location', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());
    $courier = User::factory()->courier()->create();
    $shipment->update(['pickup_courier_id' => $courier->id, 'pickup_assigned_at' => now()]);

    Sanctum::actingAs($courier);

    $this->getJson("/api/courier/tasks/{$shipment->id}")
        ->assertOk()
        ->assertJsonPath('task_kind', 'pickup')
        ->assertJsonPath('shipment.id', $shipment->id)
        ->assertJsonPath('shipment.recipient_name', 'مستلم تجريبي')
        ->assertJsonPath('shipment.pickup_address', 'صنعاء - شارع الزبيري، جوار الجامعة')
        ->assertJsonPath('shipment.pickup_latitude', 15.3694)
        ->assertJsonPath('shipment.pickup_longitude', 44.1910)
        ->assertJsonCount(1, 'shipment.parcels');
});

test('a courier cannot read another courier task or an unassigned shipment', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());
    $owner = User::factory()->courier()->create();
    $stranger = User::factory()->courier()->create();
    $shipment->update(['pickup_courier_id' => $owner->id, 'pickup_assigned_at' => now()]);

    Sanctum::actingAs($stranger);
    $this->getJson("/api/courier/tasks/{$shipment->id}")->assertNotFound();

    $unassigned = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch(), 'awaiting_pickup', '222222');
    $this->getJson("/api/courier/tasks/{$unassigned->id}")->assertNotFound();
});

test('non-couriers cannot use the courier task endpoints', function () {
    courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());

    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/courier/tasks')->assertForbidden();

    Sanctum::actingAs(User::factory()->driver()->create());
    $this->getJson('/api/courier/tasks')->assertForbidden();
});

/*
|--------------------------------------------------------------------------
| Pickup execution
|--------------------------------------------------------------------------
*/

test('the assigned courier verifies pickup with the sender code and the same code is returned for the branch', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());
    $courier = User::factory()->courier()->create();
    $shipment->update(['pickup_courier_id' => $courier->id, 'pickup_assigned_at' => now()]);

    Sanctum::actingAs($courier);

    $response = $this->postJson("/api/courier/tasks/{$shipment->id}/verify-pickup", [
        'code' => '654321',
    ])->assertOk()
        ->assertJsonPath('shipment.status', 'to_source_branch')
        ->assertJsonStructure(['message', 'branch_confirmation_code', 'shipment']);

    // ONE CODE END-TO-END: the returned branch code IS the pickup code.
    expect($response->json('branch_confirmation_code'))->toBe('654321');

    $shipment->refresh();
    expect($shipment->verifications()
        ->where('verification_type', VerificationType::PickupFromCustomer)
        ->whereNotNull('verified_at')
        ->exists())->toBeTrue()
        ->and($shipment->verifications()->count())->toBe(1)
        ->and($shipment->trackingEvents()->where('status', 'to_source_branch')->exists())->toBeTrue();

    // The completed pickup leaves the courier's task list.
    $this->getJson('/api/courier/tasks')
        ->assertOk()
        ->assertJsonPath('counts.all', 0);
});

test('pickup verification rejects a wrong code and an expired code', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());
    $courier = User::factory()->courier()->create();
    $shipment->update(['pickup_courier_id' => $courier->id, 'pickup_assigned_at' => now()]);

    Sanctum::actingAs($courier);

    $this->postJson("/api/courier/tasks/{$shipment->id}/verify-pickup", [
        'code' => '000000',
    ])->assertUnprocessable()->assertJsonValidationErrors('code');

    $expired = courierTaskShipment(
        tripsSourceBranch(),
        tripsDestinationBranch(),
        'awaiting_pickup',
        '999888',
        now()->subDay(),
    );
    $expired->update(['pickup_courier_id' => $courier->id, 'pickup_assigned_at' => now()]);

    $this->postJson("/api/courier/tasks/{$expired->id}/verify-pickup", [
        'code' => '999888',
    ])->assertUnprocessable()->assertJsonValidationErrors('code');
});

test('a courier cannot verify a pickup that is not their task', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());
    $owner = User::factory()->courier()->create();
    $stranger = User::factory()->courier()->create();
    $shipment->update(['pickup_courier_id' => $owner->id, 'pickup_assigned_at' => now()]);

    Sanctum::actingAs($stranger);

    $this->postJson("/api/courier/tasks/{$shipment->id}/verify-pickup", [
        'code' => '654321',
    ])->assertNotFound();

    expect($shipment->refresh()->status->value)->toBe('awaiting_pickup');
});

test('pickup cannot be verified twice', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch());
    $courier = User::factory()->courier()->create();
    $shipment->update(['pickup_courier_id' => $courier->id, 'pickup_assigned_at' => now()]);

    Sanctum::actingAs($courier);

    $this->postJson("/api/courier/tasks/{$shipment->id}/verify-pickup", [
        'code' => '654321',
    ])->assertOk();

    $this->postJson("/api/courier/tasks/{$shipment->id}/verify-pickup", [
        'code' => '654321',
    ])->assertUnprocessable()->assertJsonValidationErrors('status');
});

/*
|--------------------------------------------------------------------------
| Delivery execution
|--------------------------------------------------------------------------
*/

test('the assigned delivery courier can start the delivery from the destination branch', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch(), 'at_destination_branch', null);
    $courier = User::factory()->courier()->create();
    $shipment->update(['delivery_courier_id' => $courier->id, 'delivery_assigned_at' => now()]);

    Sanctum::actingAs($courier);

    $this->postJson("/api/courier/tasks/{$shipment->id}/start-delivery")
        ->assertOk()
        ->assertJsonPath('shipment.status', 'out_for_delivery');

    expect($shipment->refresh()->trackingEvents()
        ->where('status', 'out_for_delivery')->exists())->toBeTrue();

    // Still my task while out for delivery.
    $this->getJson('/api/courier/tasks?kind=delivery')
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
});

test('delivery can also start from awaiting delivery', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch(), 'at_destination_branch', null);
    $courier = User::factory()->courier()->create();
    $shipment->update(['delivery_courier_id' => $courier->id, 'delivery_assigned_at' => now()]);

    Sanctum::actingAs($courier);

    $this->postJson("/api/courier/tasks/{$shipment->id}/start-delivery")
        ->assertOk()
        ->assertJsonPath('shipment.status', 'out_for_delivery');
});

test('start delivery rejects the wrong state and other couriers tasks', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch(), 'at_source_branch', null);
    $courier = User::factory()->courier()->create();
    $stranger = User::factory()->courier()->create();
    $shipment->update(['delivery_courier_id' => $courier->id, 'delivery_assigned_at' => now()]);

    Sanctum::actingAs($stranger);
    $this->postJson("/api/courier/tasks/{$shipment->id}/start-delivery")->assertNotFound();

    Sanctum::actingAs($courier);
    $this->postJson("/api/courier/tasks/{$shipment->id}/start-delivery")
        ->assertUnprocessable()->assertJsonValidationErrors('status');
});

test('only the assigned delivery courier can verify the final delivery', function () {
    $shipment = courierTaskShipment(tripsSourceBranch(), tripsDestinationBranch(), 'out_for_delivery', null);
    $courier = User::factory()->courier()->create();
    $stranger = User::factory()->courier()->create();
    $shipment->update(['delivery_courier_id' => $courier->id, 'delivery_assigned_at' => now()]);
    $code = courierDeliveryCodeFor($shipment);

    Sanctum::actingAs($stranger);
    $this->postJson("/api/shipments/{$shipment->id}/verify-delivery", [
        'code' => $code,
    ])->assertForbidden();

    Sanctum::actingAs($courier);
    $this->postJson("/api/shipments/{$shipment->id}/verify-delivery", [
        'code' => $code,
    ])->assertOk()
        ->assertJsonPath('shipment.status', 'delivered');
});

/*
|--------------------------------------------------------------------------
| Trip arrival guarantees a delivery code
|--------------------------------------------------------------------------
*/

test('a shipment arriving by trip without a delivery code gets one generated on arrival', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $driver = User::factory()->driver()->create();
    $shipment = courierTaskShipment($source, $destination, 'at_source_branch', null);

    Sanctum::actingAs(User::factory()->admin()->create());
    $trip = $this->postJson('/api/trips', [
        'source_branch_id' => $source->id,
        'destination_branch_id' => $destination->id,
        'driver_user_id' => $driver->id,
    ])->assertCreated()->json('trip');

    $this->postJson("/api/trips/{$trip['id']}/shipments", [
        'shipment_id' => $shipment->id,
    ])->assertOk();

    Sanctum::actingAs($driver);
    $otpCode = $this->postJson("/api/trips/{$trip['id']}/depart")->assertOk()->json('otp_code');
    $this->postJson("/api/trips/{$trip['id']}/arrive", ['code' => $otpCode])->assertOk()
        ->assertJsonPath('trip.status', 'completed');

    $shipment->refresh();
    expect($shipment->status->value)->toBe('at_destination_branch')
        ->and($shipment->verifications()
            ->where('verification_type', VerificationType::DeliveryToRecipient)
            ->whereNull('verified_at')
            ->exists())->toBeTrue();
});

test('a shipment arriving by trip keeps its existing delivery code without duplication', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $driver = User::factory()->driver()->create();
    $shipment = courierTaskShipment($source, $destination, 'at_source_branch', null);
    courierDeliveryCodeFor($shipment);

    Sanctum::actingAs(User::factory()->admin()->create());
    $trip = $this->postJson('/api/trips', [
        'source_branch_id' => $source->id,
        'destination_branch_id' => $destination->id,
        'driver_user_id' => $driver->id,
    ])->assertCreated()->json('trip');

    $this->postJson("/api/trips/{$trip['id']}/shipments", [
        'shipment_id' => $shipment->id,
    ])->assertOk();

    Sanctum::actingAs($driver);
    $otpCode = $this->postJson("/api/trips/{$trip['id']}/depart")->assertOk()->json('otp_code');
    $this->postJson("/api/trips/{$trip['id']}/arrive", ['code' => $otpCode])->assertOk();

    expect($shipment->verifications()
        ->where('verification_type', VerificationType::DeliveryToRecipient)
        ->count())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| End-to-end mini flow
|--------------------------------------------------------------------------
*/

test('the full courier flow: create, assign, pickup, handover, trip, delivery', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $pickupCourier = User::factory()->courier()->create();
    $deliveryCourier = User::factory()->courier()->create();
    $driver = User::factory()->driver()->create();
    $admin = User::factory()->admin()->create();

    // 1. The customer creates the shipment through the real API.
    $customer = User::factory()->create();
    Sanctum::actingAs($customer);
    $created = $this->postJson('/api/customer/shipments', [
        'recipient_name' => 'محمد عبدالله',
        'recipient_phone' => '777123456',
        'sender_branch_id' => $source->id,
        'receiver_branch_id' => $destination->id,
        'pickup_method' => 'another_address',
        ...pickupLocationPayload(),
        'pickup_person' => 'أحمد علي',
        'pickup_address' => 'صنعاء - شارع الزبيري',
        'pickup_latitude' => 15.3694,
        'pickup_longitude' => 44.1910,
        'pickup_date' => '2026-12-10',
        'pickup_slot' => 'afternoon',
        'parcels' => [
            [
                'type' => 'documents',
                'description' => 'ملفات جامعية',
                'item_count' => 1,
                'weight' => 1.0,
                'is_fragile' => false,
                'has_chemicals' => false,
            ],
        ],
    ])->assertCreated()->json('shipment');

    $shipment = Shipment::query()->findOrFail($created['id']);
    $pickupCode = $shipment->verifications()
        ->where('verification_type', VerificationType::PickupFromCustomer)
        ->value('code');
    expect($pickupCode)->not->toBeNull();

    // 2. Admin assigns the pickup courier.
    Sanctum::actingAs($admin);
    $this->postJson("/api/shipments/{$shipment->id}/assign-pickup-courier", [
        'user_id' => $pickupCourier->id,
    ])->assertOk();

    // 3. The courier sees the pickup task and verifies pickup with the sender code.
    Sanctum::actingAs($pickupCourier);
    $this->getJson('/api/courier/tasks?kind=pickup')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $shipment->id);

    $branchCode = $this->postJson("/api/courier/tasks/{$shipment->id}/verify-pickup", [
        'code' => $pickupCode,
    ])->assertOk()
        ->assertJsonPath('shipment.status', 'to_source_branch')
        ->json('branch_confirmation_code');

    // 4. The source branch employee verifies the branch handover.
    Sanctum::actingAs(tripsEmployeeFor($source));
    $deliveryCode = $this->postJson("/api/shipments/{$shipment->id}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertOk()
        ->assertJsonPath('shipment.status', 'at_source_branch')
        ->json('delivery_confirmation_code');
    expect($deliveryCode)->toBeString()->toHaveLength(6);

    // 5. A trip carries the shipment to the destination branch.
    Sanctum::actingAs($admin);
    $trip = $this->postJson('/api/trips', [
        'source_branch_id' => $source->id,
        'destination_branch_id' => $destination->id,
        'driver_user_id' => $driver->id,
    ])->assertCreated()->json('trip');

    $this->postJson("/api/trips/{$trip['id']}/shipments", [
        'shipment_id' => $shipment->id,
    ])->assertOk();

    Sanctum::actingAs($driver);
    $otpCode = $this->postJson("/api/trips/{$trip['id']}/depart")->assertOk()->json('otp_code');
    $this->postJson("/api/trips/{$trip['id']}/arrive", ['code' => $otpCode])->assertOk();

    expect($shipment->refresh()->status->value)->toBe('at_destination_branch');

    // 6. The destination branch employee assigns the delivery courier.
    Sanctum::actingAs(tripsEmployeeFor($destination));
    $this->postJson("/api/shipments/{$shipment->id}/assign-delivery-courier", [
        'user_id' => $deliveryCourier->id,
    ])->assertOk();

    // 7. The delivery courier starts the delivery and confirms it with the recipient code.
    Sanctum::actingAs($deliveryCourier);
    $this->getJson('/api/courier/tasks?kind=delivery')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $shipment->id);

    $this->postJson("/api/courier/tasks/{$shipment->id}/start-delivery")
        ->assertOk()
        ->assertJsonPath('shipment.status', 'out_for_delivery');

    $this->postJson("/api/shipments/{$shipment->id}/verify-delivery", [
        'code' => $deliveryCode,
    ])->assertOk()
        ->assertJsonPath('shipment.status', 'delivered');

    $shipment->refresh();
    expect($shipment->status->value)->toBe('delivered')
        ->and($shipment->trackingEvents()->where('status', 'delivered')->exists())->toBeTrue()
        ->and($shipment->trackingEvents()->where('status', 'out_for_delivery')->exists())->toBeTrue();
});
