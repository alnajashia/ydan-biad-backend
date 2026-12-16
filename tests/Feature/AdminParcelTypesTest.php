<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerNotification;
use App\Features\Customers\Infrastructure\Persistence\Models\Parcel;
use App\Features\Customers\Infrastructure\Persistence\Models\ParcelTypeModel;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Infrastructure\Persistence\Models\SmsMessage;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Database\Seeders\ParcelTypesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(ParcelTypesSeeder::class);
    Sanctum::actingAs(User::factory()->admin()->create());
});

test('an admin can list, create, update and delete parcel types', function () {
    $this->getJson('/api/admin/parcel-types')
        ->assertOk()
        ->assertJsonCount(11, 'data')
        ->assertJsonPath('data.0.code', 'documents');

    $created = $this->postJson('/api/admin/parcel-types', [
        'name_ar' => 'أثاث منزلي',
        'name_en' => 'Home Furniture',
    ])->assertCreated()
        ->assertJsonPath('parcel_type.name_ar', 'أثاث منزلي')
        ->assertJsonPath('parcel_type.code', 'home_furniture')
        ->json('parcel_type');

    $this->patchJson("/api/admin/parcel-types/{$created['id']}", [
        'name_ar' => 'أثاث مكتبي',
        'code' => 'furniture_home',
    ])->assertOk()
        ->assertJsonPath('parcel_type.name_ar', 'أثاث مكتبي')
        ->assertJsonPath('parcel_type.code', 'furniture_home');

    $this->deleteJson("/api/admin/parcel-types/{$created['id']}")->assertOk();
    $this->assertDatabaseMissing('parcel_types', ['id' => $created['id']]);
});

test('creating a parcel type without an english name generates a custom code', function () {
    $this->postJson('/api/admin/parcel-types', ['name_ar' => 'زجاجيات'])
        ->assertCreated()
        ->assertJsonPath('parcel_type.name_ar', 'زجاجيات');

    expect(ParcelTypeModel::query()->where('name_ar', 'زجاجيات')->value('code'))
        ->toStartWith('custom_');
});

test('parcel type codes and arabic names must be unique', function () {
    $this->postJson('/api/admin/parcel-types', [
        'name_ar' => 'مستندات',
    ])->assertUnprocessable()->assertJsonValidationErrors('name_ar');

    $this->postJson('/api/admin/parcel-types', [
        'name_ar' => 'أوراق رسمية',
        'code' => 'documents',
    ])->assertUnprocessable()->assertJsonValidationErrors('code');

    $documents = ParcelTypeModel::query()->where('code', 'documents')->firstOrFail();
    $this->patchJson("/api/admin/parcel-types/{$documents->id}", [
        'name_ar' => 'مستندات',
        'code' => 'documents',
    ])->assertOk();
});

test('a parcel type used by a shipment cannot be deleted', function () {
    $type = ParcelTypeModel::query()->where('code', 'documents')->firstOrFail();
    $customer = Customer::factory()->create();
    $shipment = Shipment::query()->create([
        'tracking_number' => 'YD-TEST-0001',
        'customer_id' => $customer->id,
        'recipient_name' => 'مستلم',
        'recipient_phone' => '777000111',
    ]);
    Parcel::query()->create([
        'shipment_id' => $shipment->id,
        'parcel_type_id' => $type->id,
        'type_code' => $type->code,
    ]);

    $this->deleteJson("/api/admin/parcel-types/{$type->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('parcel_type');

    $this->assertDatabaseHas('parcel_types', ['id' => $type->id]);
});

test('parcel type management is admin only', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/admin/parcel-types')->assertForbidden();
    $this->postJson('/api/admin/parcel-types', ['name_ar' => 'جديد'])->assertForbidden();
});

test('activating a suspended account stores an sms and an in-app notification', function () {
    $user = User::factory()->suspended()->create(['phone' => '777123456']);

    $this->patchJson("/api/users/{$user->id}/activate")
        ->assertOk()
        ->assertJsonPath('user.status', 'active');

    $this->assertDatabaseHas('sms_messages', [
        'recipient_phone' => '777123456',
        'purpose' => 'account_activated',
        'user_id' => $user->id,
        'status' => 'queued',
    ]);
    expect(SmsMessage::query()->where('purpose', 'account_activated')->value('body'))
        ->toContain('تم تفعيل حسابك بنجاح')
        ->toContain('شكراً لتسجيلك');

    $this->assertDatabaseHas('customer_notifications', [
        'user_id' => $user->id,
        'title' => 'تم تفعيل حسابك بنجاح',
    ]);

    // Re-activating an already active account notifies nobody again.
    $this->patchJson("/api/users/{$user->id}/activate")->assertOk();
    expect(SmsMessage::query()->where('purpose', 'account_activated')->count())->toBe(1)
        ->and(CustomerNotification::query()->where('user_id', $user->id)->count())->toBe(1);
});

test('activating through user edit also stores the activation sms', function () {
    $user = User::factory()->suspended()->create(['phone' => '777654321']);

    $this->putJson("/api/users/{$user->id}", ['status' => 'active'])
        ->assertOk()
        ->assertJsonPath('user.status', 'active');

    $this->assertDatabaseHas('sms_messages', [
        'recipient_phone' => '777654321',
        'purpose' => 'account_activated',
        'user_id' => $user->id,
        'status' => 'queued',
    ]);
    expect(SmsMessage::query()->where('purpose', 'account_activated')->value('body'))
        ->toContain('تم تفعيل حسابك بنجاح')
        ->toContain('شكراً لتسجيلك');

    // Editing an already active account stores no second message.
    $this->putJson("/api/users/{$user->id}", ['status' => 'active'])->assertOk();
    expect(SmsMessage::query()->where('purpose', 'account_activated')->count())->toBe(1);
});
