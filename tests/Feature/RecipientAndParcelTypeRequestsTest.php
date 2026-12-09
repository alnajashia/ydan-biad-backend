<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use App\Features\Customers\Infrastructure\Persistence\Models\ParcelTypeModel;
use App\Features\Customers\Infrastructure\Persistence\Models\ParcelTypeRequest;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function recipientCustomer(): User
{
    $user = User::factory()->create([
        'full_name' => 'سارة أحمد',
        'phone' => '777111222',
    ]);
    Customer::factory()->create([
        'user_id' => $user->id,
        'city' => 'صنعاء',
        'district' => 'حدة',
    ]);

    return $user;
}

test('a customer can look up a registered recipient by phone', function () {
    recipientCustomer();
    $sender = User::factory()->create();
    Sanctum::actingAs($sender);

    $this->getJson('/api/customer/recipients/search?phone=777111222')
        ->assertOk()
        ->assertJsonPath('recipient.name', 'سارة أحمد')
        ->assertJsonPath('recipient.phone', '777111222')
        ->assertJsonPath('recipient.city', 'صنعاء')
        ->assertJsonPath('recipient.district', 'حدة');
});

test('recipient lookup accepts the international phone form', function () {
    recipientCustomer();
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/customer/recipients/search?phone=%2B967777111222')
        ->assertOk()
        ->assertJsonPath('recipient.name', 'سارة أحمد');
});

test('recipient lookup returns 404 for an unregistered phone', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/customer/recipients/search?phone=777000999')
        ->assertNotFound();
});

test('recipient lookup requires a customer role', function () {
    recipientCustomer();
    Sanctum::actingAs(User::factory()->employee()->create());

    $this->getJson('/api/customer/recipients/search?phone=777111222')
        ->assertForbidden();
});

test('a customer can request a new parcel type', function () {
    $sender = User::factory()->create();
    Customer::factory()->create(['user_id' => $sender->id]);
    Sanctum::actingAs($sender);

    $this->postJson('/api/customer/parcel-types/request', [
        'requested_name' => 'أجهزة منزلية',
        'description' => 'ثلاجات وغسالات',
    ])->assertCreated()
        ->assertJsonPath('parcel_type_request.requested_name', 'أجهزة منزلية')
        ->assertJsonPath('parcel_type_request.status', 'pending');

    $this->assertDatabaseHas('parcel_type_requests', ['requested_name' => 'أجهزة منزلية']);
});

test('a duplicate pending parcel-type request is rejected', function () {
    $sender = User::factory()->create();
    $customer = Customer::factory()->create(['user_id' => $sender->id]);
    ParcelTypeRequest::factory()->create([
        'customer_id' => $customer->id,
        'requested_name' => 'أجهزة منزلية',
        'status' => 'pending',
    ]);
    Sanctum::actingAs($sender);

    $this->postJson('/api/customer/parcel-types/request', [
        'requested_name' => 'أجهزة منزلية',
    ])->assertUnprocessable()->assertJsonValidationErrors('requested_name');
});

test('an admin can list parcel-type requests and approve one into the catalog', function () {
    $sender = User::factory()->create();
    $customer = Customer::factory()->create(['user_id' => $sender->id]);
    $request = ParcelTypeRequest::factory()->create([
        'customer_id' => $customer->id,
        'requested_name' => 'أجهزة منزلية',
        'status' => 'pending',
    ]);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson('/api/admin/parcel-types/requests?status=pending')
        ->assertOk()
        ->assertJsonPath('data.0.requested_name', 'أجهزة منزلية');

    $this->postJson("/api/admin/parcel-types/requests/{$request->id}/approve")
        ->assertOk()
        ->assertJsonPath('parcel_type_request.status', 'approved');

    $this->assertDatabaseHas('parcel_types', ['name_ar' => 'أجهزة منزلية']);
    // The catalog code is the transliterated slug of the Arabic name.
    expect(ParcelTypeModel::query()->where('name_ar', 'أجهزة منزلية')->value('code'))
        ->toBeString()
        ->not->toBeEmpty();
});

test('an admin can reject a parcel-type request without touching the catalog', function () {
    $sender = User::factory()->create();
    $customer = Customer::factory()->create(['user_id' => $sender->id]);
    $request = ParcelTypeRequest::factory()->create([
        'customer_id' => $customer->id,
        'requested_name' => 'أجهزة منزلية',
        'status' => 'pending',
    ]);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/admin/parcel-types/requests/{$request->id}/reject")
        ->assertOk()
        ->assertJsonPath('parcel_type_request.status', 'rejected');

    expect(ParcelTypeModel::query()->where('name_ar', 'أجهزة منزلية')->exists())->toBeFalse();
});

test('a reviewed parcel-type request cannot be reviewed again', function () {
    $sender = User::factory()->create();
    $customer = Customer::factory()->create(['user_id' => $sender->id]);
    $request = ParcelTypeRequest::factory()->create([
        'customer_id' => $customer->id,
        'status' => 'approved',
    ]);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/admin/parcel-types/requests/{$request->id}/reject")
        ->assertUnprocessable()->assertJsonValidationErrors('status');
});

test('a non-admin cannot review parcel-type requests', function () {
    $request = ParcelTypeRequest::factory()->create(['status' => 'pending']);
    Sanctum::actingAs(User::factory()->create());

    $this->postJson("/api/admin/parcel-types/requests/{$request->id}/approve")
        ->assertForbidden();
});
