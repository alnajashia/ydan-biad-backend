<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerNotification;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Infrastructure\Persistence\Models\WarehouseTransfer;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function tripsKeeperFor(Branch $branch): User
{
    $user = User::factory()->create(['role' => UserRole::WarehouseKeeper]);
    Employee::factory()->create(['user_id' => $user->id, 'branch_id' => $branch->id]);

    return $user;
}

function pendingTransfer(Branch $source, Branch $destination): WarehouseTransfer
{
    $shipment = tripsShipment($source, $destination, 'at_source_branch');
    $employeeUser = tripsEmployeeFor($source);
    $employee = Employee::query()->where('user_id', $employeeUser->id)->firstOrFail();

    return WarehouseTransfer::factory()->create([
        'shipment_id' => $shipment->id,
        'initiated_by_employee_id' => $employee->id,
        'status' => 'pending',
    ]);
}

test('a warehouse keeper confirms a pending transfer and the shipment enters the warehouse', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $transfer = pendingTransfer($source, $destination);
    $keeper = tripsKeeperFor($source);

    Sanctum::actingAs($keeper);

    $this->postJson("/api/warehouse/transfers/{$transfer->id}/confirm")
        ->assertOk()
        ->assertJsonPath('warehouse_transfer.status', 'confirmed')
        ->assertJsonPath('warehouse_transfer.shipment.status', 'at_source_branch')
        ->assertJsonPath('warehouse_transfer.shipment.warehouse_state', 'transferred');

    $shipment = Shipment::query()->findOrFail($transfer->shipment_id);
    expect($shipment->status->value)->toBe('at_source_branch')
        ->and($shipment->warehouse_state->value)->toBe('transferred')
        ->and($shipment->trackingEvents()->where('status', 'at_source_branch')->exists())->toBeTrue()
        ->and($transfer->fresh()->confirmed_by_keeper_id)->toBe(
            Employee::query()->where('user_id', $keeper->id)->value('id'),
        );
});

test('a keeper of another branch cannot confirm a transfer', function () {
    $transfer = pendingTransfer(tripsSourceBranch(), tripsDestinationBranch());
    Sanctum::actingAs(tripsKeeperFor(tripsThirdBranch()));

    $this->postJson("/api/warehouse/transfers/{$transfer->id}/confirm")->assertForbidden();
});

test('a branch employee cannot confirm a transfer', function () {
    $source = tripsSourceBranch();
    $transfer = pendingTransfer($source, tripsDestinationBranch());
    Sanctum::actingAs(tripsEmployeeFor($source));

    $this->postJson("/api/warehouse/transfers/{$transfer->id}/confirm")->assertForbidden();
});

test('a confirmed transfer cannot be confirmed again', function () {
    $source = tripsSourceBranch();
    $transfer = pendingTransfer($source, tripsDestinationBranch());
    $keeper = tripsKeeperFor($source);

    Sanctum::actingAs($keeper);
    $this->postJson("/api/warehouse/transfers/{$transfer->id}/confirm")->assertOk();

    $this->postJson("/api/warehouse/transfers/{$transfer->id}/confirm")
        ->assertUnprocessable()->assertJsonValidationErrors('transfer');
});

test('confirming a transfer whose shipment left the branch is rejected', function () {
    $source = tripsSourceBranch();
    $transfer = pendingTransfer($source, tripsDestinationBranch());
    Shipment::query()->where('id', $transfer->shipment_id)->update(['status' => 'in_transit']);
    Sanctum::actingAs(tripsKeeperFor($source));

    $this->postJson("/api/warehouse/transfers/{$transfer->id}/confirm")
        ->assertUnprocessable()->assertJsonValidationErrors('shipment');
});

test('a bulk transfer creates pending transfers and notifies the keeper once', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $keeper = tripsKeeperFor($source);
    $first = tripsShipment($source, $destination, 'at_source_branch');
    $second = tripsShipment($source, $destination, 'at_source_branch');

    Sanctum::actingAs(tripsEmployeeFor($source));

    $this->postJson('/api/employee/shipments/transfer-to-warehouse', [
        'shipment_ids' => [$first->id, $second->id],
    ])->assertOk()
        ->assertJsonPath('count', 2)
        ->assertJsonCount(2, 'warehouse_transfers');

    expect($first->fresh()->status->value)->toBe('at_source_branch')
        ->and($second->fresh()->status->value)->toBe('at_source_branch')
        ->and(WarehouseTransfer::query()->where('status', 'pending')->count())->toBe(2)
        ->and(CustomerNotification::query()->where('user_id', $keeper->id)->count())->toBe(1);

    $notification = CustomerNotification::query()->where('user_id', $keeper->id)->firstOrFail();
    expect($notification->body)->toContain('2');
});

test('a single transfer notifies the keeper once', function () {
    $source = tripsSourceBranch();
    $keeper = tripsKeeperFor($source);
    $shipment = tripsShipment($source, tripsDestinationBranch(), 'at_source_branch');

    Sanctum::actingAs(tripsEmployeeFor($source));
    $this->postJson("/api/employee/shipments/{$shipment->id}/transfer-to-warehouse")->assertOk();

    expect(CustomerNotification::query()->where('user_id', $keeper->id)->count())->toBe(1);
});

test('a keeper lists only the pending transfers of their own branch', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $mine = pendingTransfer($source, $destination);
    pendingTransfer($destination, $source);
    $keeper = tripsKeeperFor($source);

    Sanctum::actingAs($keeper);

    $this->getJson('/api/warehouse/transfers')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $mine->id);
});

test('the keeper transfer list carries the initiating employee name', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $shipment = tripsShipment($source, $destination, 'at_source_branch');
    $employeeUser = User::factory()->employee()->create(['full_name' => 'موظف التحويل']);
    $employee = Employee::factory()->create([
        'user_id' => $employeeUser->id,
        'branch_id' => $source->id,
    ]);
    WarehouseTransfer::factory()->create([
        'shipment_id' => $shipment->id,
        'initiated_by_employee_id' => $employee->id,
        'status' => 'pending',
    ]);

    Sanctum::actingAs(tripsKeeperFor($source));

    $this->getJson('/api/warehouse/transfers')
        ->assertOk()
        ->assertJsonPath('data.0.initiated_by_name', 'موظف التحويل')
        ->assertJsonPath('data.0.shipment.tracking_number', $shipment->tracking_number);
});

test('notification search matches the shipment tracking number', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $shipment = tripsShipment($source, $destination, 'at_source_branch');
    $keeper = tripsKeeperFor($source);
    CustomerNotification::query()->create([
        'user_id' => $keeper->id,
        'shipment_id' => $shipment->id,
        'title' => 'تنبيه شحنة',
        'body' => 'وصلت شحنة إلى الفرع.',
    ]);

    Sanctum::actingAs($keeper);

    $this->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonPath('data.0.shipment_tracking_number', $shipment->tracking_number);

    $this->getJson('/api/notifications?q='.urlencode($shipment->tracking_number))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});
