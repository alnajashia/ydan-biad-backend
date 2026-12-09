<?php

use App\Features\Customers\Infrastructure\Persistence\Models\CustomerNotification;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->employee = User::factory()->employee()->create();
    $this->customer = User::factory()->create();

    $this->firstUnread = CustomerNotification::create([
        'user_id' => $this->employee->id,
        'title' => 'طلب تحويل شحنة',
        'body' => 'طلب موظف آخر تحويل شحنة إلى فرعك.',
        'is_read' => false,
    ]);
    $this->secondUnread = CustomerNotification::create([
        'user_id' => $this->employee->id,
        'title' => 'شحنة جديدة في الفرع',
        'body' => 'وصلت شحنة جديدة إلى فرعك.',
        'is_read' => false,
    ]);
    CustomerNotification::create([
        'user_id' => $this->employee->id,
        'title' => 'تنبيه قديم',
        'body' => 'تمت قراءته سابقاً.',
        'is_read' => true,
        'read_at' => now(),
    ]);
    $this->customerNotification = CustomerNotification::create([
        'user_id' => $this->customer->id,
        'title' => 'تم إنشاء شحنتك',
        'body' => 'شحنتك قيد المعالجة.',
        'is_read' => false,
    ]);
});

test('an employee lists only their own notifications with an unread count', function () {
    Sanctum::actingAs($this->employee);

    $this->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('unread_count', 2)
        ->assertJsonPath('meta.total', 3);
});

test('an employee marks a notification as read through the shared endpoint', function () {
    Sanctum::actingAs($this->employee);

    $this->postJson("/api/notifications/{$this->firstUnread->id}/read")
        ->assertOk()
        ->assertJsonPath('notification.id', $this->firstUnread->id)
        ->assertJsonPath('notification.is_read', true);

    expect($this->firstUnread->fresh()->is_read)->toBeTrue();

    $this->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonPath('unread_count', 1);
});

test('a staff member cannot mark another user notification as read', function () {
    Sanctum::actingAs($this->employee);

    $this->postJson("/api/notifications/{$this->customerNotification->id}/read")
        ->assertNotFound();

    expect($this->customerNotification->fresh()->is_read)->toBeFalse();
});

test('an employee marks all of their notifications as read', function () {
    Sanctum::actingAs($this->employee);

    $this->postJson('/api/notifications/read-all')->assertOk();

    expect(CustomerNotification::query()
        ->where('user_id', $this->employee->id)
        ->where('is_read', false)
        ->count())->toBe(0);

    // The other user's notifications are untouched.
    expect($this->customerNotification->fresh()->is_read)->toBeFalse();

    $this->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonPath('unread_count', 0);
});

test('couriers and drivers can read their own notifications through the shared endpoints', function () {
    $courier = User::factory()->courier()->create();
    $driver = User::factory()->driver()->create();

    CustomerNotification::create([
        'user_id' => $courier->id,
        'title' => 'مهمة استلام جديدة',
        'body' => 'أُسندت إليك مهمة استلام.',
        'is_read' => false,
    ]);

    Sanctum::actingAs($courier);
    $this->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('unread_count', 1);

    Sanctum::actingAs($driver);
    $this->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('unread_count', 0);
});

test('customers can use the shared endpoints and the customer-prefixed contract still works', function () {
    Sanctum::actingAs($this->customer);

    $this->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('unread_count', 1);

    $this->getJson('/api/customer/notifications')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('unread_count', 1);

    $this->patchJson("/api/customer/notifications/{$this->customerNotification->id}/read")
        ->assertOk()
        ->assertJsonPath('notification.is_read', true);
});

test('guests cannot access the shared notification endpoints', function () {
    $this->getJson('/api/notifications')->assertUnauthorized();
    $this->postJson('/api/notifications/read-all')->assertUnauthorized();
});
