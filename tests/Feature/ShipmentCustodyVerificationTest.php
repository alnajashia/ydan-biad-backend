<?php

use App\Features\Customers\Domain\Enums\VerificationType;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Database\Seeders\CustomerReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * Create a shipment through the real customer flow and verify the pickup
 * code, returning the shipment id and that same pickup code (ONE CODE
 * END-TO-END: the branch employee verifies the pickup code itself).
 *
 * @return array{shipment_id: int, branch_code: string}
 */
function shipmentAwaitingBranchHandover(): array
{
    test()->seed(CustomerReferenceSeeder::class);

    $customerUser = User::factory()->create();
    Sanctum::actingAs($customerUser);

    $created = test()->postJson('/api/customer/shipments', [
        'recipient_name' => 'محمد عبدالله',
        'recipient_phone' => '777123456',
        'pickup_branch' => 'فرع تعز - المدينة',
        'pickup_method' => 'another_address',
        ...pickupLocationPayload(),
        'pickup_person' => 'أحمد علي',
        'pickup_address' => 'صنعاء - شارع الزبيري',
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

    // The Sanaa branch claims the pickup by assigning its courier;
    // that branch is where the courier hands the shipment over.
    $courier = User::factory()->courier()->create();
    Sanctum::actingAs(branchEmployee(sanaaBranch()->id));
    test()->postJson("/api/shipments/{$created['id']}/assign-pickup-courier", [
        'user_id' => $courier->id,
    ])->assertOk();

    Sanctum::actingAs($customerUser);
    $pickupCode = $shipment->verifications()
        ->where('verification_type', VerificationType::PickupFromCustomer)
        ->value('code');

    $branchCode = test()->postJson("/api/customer/shipments/{$created['id']}/verify-receipt", [
        'code' => $pickupCode,
    ])->assertOk()->json('branch_confirmation_code');

    return ['shipment_id' => $created['id'], 'branch_code' => $branchCode];
}

function branchEmployee(int $branchId): User
{
    $user = User::factory()->employee()->create();
    Employee::factory()->create(['user_id' => $user->id, 'branch_id' => $branchId]);

    return $user;
}

function taizBranch(): Branch
{
    return Branch::query()->where('name', 'فرع تعز - المدينة')->firstOrFail();
}

function sanaaBranch(): Branch
{
    return Branch::query()->where('name', 'فرع صنعاء - حدة')->firstOrFail();
}

test('a branch employee can verify the branch handover code and receives the delivery code', function () {
    ['shipment_id' => $shipmentId, 'branch_code' => $branchCode] = shipmentAwaitingBranchHandover();

    Sanctum::actingAs(branchEmployee(sanaaBranch()->id));

    $response = $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertOk()
        ->assertJsonPath('shipment.status', 'at_source_branch')
        ->assertJsonStructure(['message', 'delivery_confirmation_code', 'shipment']);

    expect($response->json('delivery_confirmation_code'))->toBeString()->toHaveLength(6);

    $shipment = Shipment::query()->findOrFail($shipmentId);
    // The pickup code row stays the verified first-leg code, and the
    // handover generates the delivery code — no second branch code exists.
    expect($shipment->verifications()
        ->where('verification_type', VerificationType::PickupFromCustomer)
        ->whereNotNull('verified_at')
        ->exists())->toBeTrue()
        ->and($shipment->verifications()
            ->where('verification_type', VerificationType::DeliveryToRecipient)
            ->where('code', $response->json('delivery_confirmation_code'))
            ->exists())->toBeTrue()
        ->and($shipment->verifications()->count())->toBe(2);
});

test('a branch employee cannot verify a handover with a wrong code', function () {
    ['shipment_id' => $shipmentId] = shipmentAwaitingBranchHandover();

    Sanctum::actingAs(branchEmployee(sanaaBranch()->id));

    $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => 'BR-000000',
    ])->assertUnprocessable()->assertJsonValidationErrors('code');
});

test('an employee of another branch cannot verify the branch handover', function () {
    ['shipment_id' => $shipmentId, 'branch_code' => $branchCode] = shipmentAwaitingBranchHandover();

    Sanctum::actingAs(branchEmployee(taizBranch()->id));

    $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertForbidden();
});

test('an employee without a branch profile cannot verify the branch handover', function () {
    ['shipment_id' => $shipmentId, 'branch_code' => $branchCode] = shipmentAwaitingBranchHandover();

    Sanctum::actingAs(User::factory()->employee()->create());

    $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertForbidden();
});

test('a customer cannot verify the branch handover', function () {
    ['shipment_id' => $shipmentId, 'branch_code' => $branchCode] = shipmentAwaitingBranchHandover();

    // The acting user is still the shipment's customer from the setup flow.
    $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertForbidden();
});

test('an expired pickup code is rejected at the branch handover', function () {
    ['shipment_id' => $shipmentId] = shipmentAwaitingBranchHandover();

    $shipment = Shipment::query()->findOrFail($shipmentId);
    $shipment->verifications()
        ->where('verification_type', VerificationType::PickupFromCustomer)
        ->update(['expires_at' => now()->subDay()]);

    $branchCode = $shipment->verifications()
        ->where('verification_type', VerificationType::PickupFromCustomer)
        ->value('code');

    Sanctum::actingAs(branchEmployee(sanaaBranch()->id));

    $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertUnprocessable()->assertJsonValidationErrors('code');
});

test('verifying a handover for a missing shipment returns 404', function () {
    $this->seed(CustomerReferenceSeeder::class);
    Sanctum::actingAs(branchEmployee(taizBranch()->id));

    $this->postJson('/api/shipments/99999/verify-branch-handover', [
        'code' => 'BR-123456',
    ])->assertNotFound();
});

test('a courier can verify the delivery code and the shipment becomes delivered', function () {
    ['shipment_id' => $shipmentId, 'branch_code' => $branchCode] = shipmentAwaitingBranchHandover();

    Sanctum::actingAs(branchEmployee(sanaaBranch()->id));
    $deliveryCode = $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertOk()->json('delivery_confirmation_code');

    Sanctum::actingAs(User::factory()->courier()->create());

    $this->postJson("/api/shipments/{$shipmentId}/verify-delivery", [
        'code' => $deliveryCode,
    ])->assertOk()
        ->assertJsonPath('shipment.status', 'delivered');

    $shipment = Shipment::query()->findOrFail($shipmentId);
    expect($shipment->trackingEvents()->where('status', 'delivered')->exists())->toBeTrue();
});

test('a destination branch employee can verify the delivery code', function () {
    ['shipment_id' => $shipmentId, 'branch_code' => $branchCode] = shipmentAwaitingBranchHandover();

    Sanctum::actingAs(branchEmployee(sanaaBranch()->id));
    $deliveryCode = $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertOk()->json('delivery_confirmation_code');

    Sanctum::actingAs(branchEmployee(taizBranch()->id));
    $this->postJson("/api/shipments/{$shipmentId}/verify-delivery", [
        'code' => $deliveryCode,
    ])->assertOk()
        ->assertJsonPath('shipment.status', 'delivered');
});

test('an employee of another branch cannot verify the delivery code', function () {
    ['shipment_id' => $shipmentId, 'branch_code' => $branchCode] = shipmentAwaitingBranchHandover();

    Sanctum::actingAs(branchEmployee(sanaaBranch()->id));
    $deliveryCode = $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertOk()->json('delivery_confirmation_code');

    Sanctum::actingAs(branchEmployee(sanaaBranch()->id));

    $this->postJson("/api/shipments/{$shipmentId}/verify-delivery", [
        'code' => $deliveryCode,
    ])->assertForbidden();
});

test('a customer cannot verify the delivery code', function () {
    ['shipment_id' => $shipmentId, 'branch_code' => $branchCode] = shipmentAwaitingBranchHandover();

    Sanctum::actingAs(branchEmployee(sanaaBranch()->id));
    $deliveryCode = $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertOk()->json('delivery_confirmation_code');

    Sanctum::actingAs(User::factory()->create());

    $this->postJson("/api/shipments/{$shipmentId}/verify-delivery", [
        'code' => $deliveryCode,
    ])->assertForbidden();
});

test('a courier cannot verify delivery with a wrong code', function () {
    ['shipment_id' => $shipmentId, 'branch_code' => $branchCode] = shipmentAwaitingBranchHandover();

    Sanctum::actingAs(branchEmployee(sanaaBranch()->id));
    $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertOk();

    Sanctum::actingAs(User::factory()->courier()->create());

    $this->postJson("/api/shipments/{$shipmentId}/verify-delivery", [
        'code' => '000000',
    ])->assertUnprocessable()->assertJsonValidationErrors('code');
});

test('a delivery code cannot be reused after successful verification', function () {
    ['shipment_id' => $shipmentId, 'branch_code' => $branchCode] = shipmentAwaitingBranchHandover();

    Sanctum::actingAs(branchEmployee(sanaaBranch()->id));
    $deliveryCode = $this->postJson("/api/shipments/{$shipmentId}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertOk()->json('delivery_confirmation_code');

    $courier = User::factory()->courier()->create();
    Sanctum::actingAs($courier);

    $this->postJson("/api/shipments/{$shipmentId}/verify-delivery", [
        'code' => $deliveryCode,
    ])->assertOk();

    $this->postJson("/api/shipments/{$shipmentId}/verify-delivery", [
        'code' => $deliveryCode,
    ])->assertUnprocessable()->assertJsonValidationErrors('code');
});
