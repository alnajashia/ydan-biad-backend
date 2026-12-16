<?php

use App\Features\Customers\Domain\Enums\VerificationType;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerAddress;
use App\Features\Customers\Infrastructure\Persistence\Models\District;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * A customer account (user + customer record) pair.
 *
 * @return array{User, Customer}
 */
function homeDeliveryCustomer(): array
{
    $user = User::factory()->create();
    $customer = Customer::factory()->create(['user_id' => $user->id]);

    return [$user, $customer];
}

function homeDeliveryShipment(
    Customer $customer,
    Branch $source,
    Branch $destination,
    string $status = 'at_destination_branch',
): Shipment {
    return Shipment::query()->create([
        'tracking_number' => 'YD-HOME-'.strtoupper(uniqid()),
        'customer_id' => $customer->id,
        'status' => $status,
        'recipient_name' => 'محمد عبدالله',
        'recipient_phone' => '777123456',
        'sender_branch_id' => $source->id,
        'receiver_branch_id' => $destination->id,
        'total_weight' => 1.5,
        'total_price' => 2000,
    ]);
}

function homeDeliveryAddress(Customer $customer): CustomerAddress
{
    $city = City::query()->firstOrCreate(['name_ar' => 'عدن'], ['name_en' => 'Aden']);
    $district = District::query()->firstOrCreate(
        ['city_id' => $city->id, 'name_ar' => 'التواهي'],
        ['name_en' => 'Al Tawahi'],
    );

    return CustomerAddress::query()->create([
        'customer_id' => $customer->id,
        'label' => 'المنزل',
        'city_id' => $city->id,
        'district_id' => $district->id,
        'address_line' => 'شارع الملكة أروى، عمارة النور، شقة 4',
        'latitude' => 12.7855,
        'longitude' => 45.0187,
        'is_default' => true,
    ]);
}

/*
|--------------------------------------------------------------------------
| Request — saved address path («بعنوان مسجل»)
|--------------------------------------------------------------------------
*/

test('a customer requests home delivery with a saved address', function () {
    [$user, $customer] = homeDeliveryCustomer();
    $destination = tripsDestinationBranch();
    City::query()->where('name_ar', 'عدن')->update(['delivery_price' => 500]);
    $shipment = homeDeliveryShipment($customer, tripsSourceBranch(), $destination);
    $address = homeDeliveryAddress($customer);

    Sanctum::actingAs($user);

    $this->postJson("/api/customer/shipments/{$shipment->id}/request-home-delivery", [
        'address_id' => $address->id,
    ])
        ->assertOk()
        ->assertJsonPath('shipment.status', 'at_destination_branch')
        ->assertJsonPath('shipment.delivery_fee', 500)
        ->assertJsonPath('shipment.delivery_address.source', 'saved')
        ->assertJsonPath('shipment.delivery_address.address_id', $address->id)
        ->assertJsonPath('shipment.delivery_address.city', 'عدن')
        ->assertJsonPath('shipment.delivery_address.address_details', 'شارع الملكة أروى، عمارة النور، شقة 4')
        // The priced total never changes when home delivery is requested.
        ->assertJsonPath('shipment.total_price', 2000);

    $shipment->refresh();
    expect($shipment->home_delivery_requested_at)->not->toBeNull()
        ->and($shipment->trackingEvents()->where('status', 'at_destination_branch')->exists())->toBeTrue();
});

test('a saved address of another customer cannot be used', function () {
    [$user, $customer] = homeDeliveryCustomer();
    [, $otherCustomer] = homeDeliveryCustomer();
    $shipment = homeDeliveryShipment($customer, tripsSourceBranch(), tripsDestinationBranch());
    $foreignAddress = homeDeliveryAddress($otherCustomer);

    Sanctum::actingAs($user);

    $this->postJson("/api/customer/shipments/{$shipment->id}/request-home-delivery", [
        'address_id' => $foreignAddress->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('address_id');

    expect($shipment->refresh()->status->value)->toBe('at_destination_branch');
});

/*
|--------------------------------------------------------------------------
| Request — free-form path («ليس لدي عنوان»)
|--------------------------------------------------------------------------
*/

test('a customer requests home delivery with a free-form address', function () {
    [$user, $customer] = homeDeliveryCustomer();
    $destination = tripsDestinationBranch();
    $district = District::query()->create([
        'city_id' => $destination->city_id,
        'name_ar' => 'التواهي',
        'name_en' => 'Al Tawahi',
    ]);
    $shipment = homeDeliveryShipment($customer, tripsSourceBranch(), $destination);

    Sanctum::actingAs($user);

    $this->postJson("/api/customer/shipments/{$shipment->id}/request-home-delivery", [
        'city_id' => $destination->city_id,
        'district_id' => $district->id,
        'address_details' => 'حي التواهي، جوار الميناء، منزل رقم 12',
        'latitude' => 12.7855,
        'longitude' => 45.0187,
    ])
        ->assertOk()
        ->assertJsonPath('shipment.status', 'at_destination_branch')
        ->assertJsonPath('shipment.delivery_address.source', 'custom')
        ->assertJsonPath('shipment.delivery_address.city_id', $destination->city_id)
        ->assertJsonPath('shipment.delivery_address.district_id', $district->id)
        ->assertJsonPath('shipment.delivery_address.city', 'عدن')
        ->assertJsonPath('shipment.delivery_address.district', 'التواهي')
        ->assertJsonPath('shipment.delivery_address.address_details', 'حي التواهي، جوار الميناء، منزل رقم 12');
});

test('a free-form district must belong to the chosen city', function () {
    [$user, $customer] = homeDeliveryCustomer();
    $destination = tripsDestinationBranch();
    $otherCityDistrict = District::query()->create([
        'city_id' => tripsSourceBranch()->city_id,
        'name_ar' => 'المعلا',
        'name_en' => 'Al Maalla',
    ]);
    $shipment = homeDeliveryShipment($customer, tripsSourceBranch(), $destination);

    Sanctum::actingAs($user);

    $this->postJson("/api/customer/shipments/{$shipment->id}/request-home-delivery", [
        'city_id' => $destination->city_id,
        'district_id' => $otherCityDistrict->id,
        'address_details' => 'عنوان ما',
    ])->assertUnprocessable()->assertJsonValidationErrors('district_id');
});

test('a home delivery request needs one of the two address shapes', function () {
    [$user, $customer] = homeDeliveryCustomer();
    $shipment = homeDeliveryShipment($customer, tripsSourceBranch(), tripsDestinationBranch());

    Sanctum::actingAs($user);

    $this->postJson("/api/customer/shipments/{$shipment->id}/request-home-delivery", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['city_id', 'district_id', 'address_details']);
});

/*
|--------------------------------------------------------------------------
| Request — state & ownership guards
|--------------------------------------------------------------------------
*/

test('home delivery can only be requested at the destination branch', function () {
    [$user, $customer] = homeDeliveryCustomer();
    $shipment = homeDeliveryShipment($customer, tripsSourceBranch(), tripsDestinationBranch(), 'awaiting_pickup');
    $address = homeDeliveryAddress($customer);

    Sanctum::actingAs($user);

    $this->postJson("/api/customer/shipments/{$shipment->id}/request-home-delivery", [
        'address_id' => $address->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('shipment');
});

test('another customer cannot request or cancel home delivery on my shipment', function () {
    [$user, $customer] = homeDeliveryCustomer();
    [$stranger] = homeDeliveryCustomer();
    $shipment = homeDeliveryShipment($customer, tripsSourceBranch(), tripsDestinationBranch());
    $address = homeDeliveryAddress($customer);

    Sanctum::actingAs($stranger);

    $this->postJson("/api/customer/shipments/{$shipment->id}/request-home-delivery", [
        'address_id' => $address->id,
    ])->assertNotFound();

    $this->postJson("/api/customer/shipments/{$shipment->id}/cancel-home-delivery")
        ->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| Cancel
|--------------------------------------------------------------------------
*/

test('a customer cancels a home delivery request and the shipment waits at the branch again', function () {
    [$user, $customer] = homeDeliveryCustomer();
    $destination = tripsDestinationBranch();
    City::query()->where('name_ar', 'عدن')->update(['delivery_price' => 500]);
    $shipment = homeDeliveryShipment($customer, tripsSourceBranch(), $destination);
    $address = homeDeliveryAddress($customer);
    $courier = User::factory()->courier()->create();

    Sanctum::actingAs($user);
    $this->postJson("/api/customer/shipments/{$shipment->id}/request-home-delivery", [
        'address_id' => $address->id,
    ])->assertOk();

    // The branch organizes a courier for the requested delivery…
    Sanctum::actingAs(User::factory()->admin()->create());
    $this->postJson("/api/shipments/{$shipment->id}/assign-delivery-courier", [
        'user_id' => $courier->id,
    ])->assertOk();

    // …but the customer changes their mind before it goes out.
    Sanctum::actingAs($user);
    $this->postJson("/api/customer/shipments/{$shipment->id}/cancel-home-delivery")
        ->assertOk()
        ->assertJsonPath('shipment.status', 'at_destination_branch')
        ->assertJsonPath('shipment.delivery_address', null)
        ->assertJsonPath('shipment.delivery_fee', null)
        ->assertJsonPath('shipment.home_delivery_requested_at', null);

    $shipment->refresh();
    expect($shipment->delivery_courier_id)->toBeNull()
        ->and($shipment->delivery_assigned_at)->toBeNull();
});

test('a home delivery request cannot be cancelled once the courier is out', function () {
    [$user, $customer] = homeDeliveryCustomer();
    $shipment = homeDeliveryShipment($customer, tripsSourceBranch(), tripsDestinationBranch());
    $address = homeDeliveryAddress($customer);
    $courier = User::factory()->courier()->create();

    Sanctum::actingAs($user);
    $this->postJson("/api/customer/shipments/{$shipment->id}/request-home-delivery", [
        'address_id' => $address->id,
    ])->assertOk();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->postJson("/api/shipments/{$shipment->id}/assign-delivery-courier", [
        'user_id' => $courier->id,
    ])->assertOk();

    Sanctum::actingAs($courier);
    $this->postJson("/api/courier/tasks/{$shipment->id}/start-delivery")
        ->assertOk()
        ->assertJsonPath('shipment.status', 'out_for_delivery');

    Sanctum::actingAs($user);
    $this->postJson("/api/customer/shipments/{$shipment->id}/cancel-home-delivery")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('shipment');

    expect($shipment->refresh()->status->value)->toBe('out_for_delivery');
});

test('cancelling without an active request is rejected', function () {
    [$user, $customer] = homeDeliveryCustomer();
    $shipment = homeDeliveryShipment($customer, tripsSourceBranch(), tripsDestinationBranch());

    Sanctum::actingAs($user);

    $this->postJson("/api/customer/shipments/{$shipment->id}/cancel-home-delivery")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('shipment');
});

/*
|--------------------------------------------------------------------------
| Full flow: arrival by trip → home delivery → courier → delivered
|--------------------------------------------------------------------------
*/

test('the full flow: trip arrival, home delivery request, courier delivery', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    City::query()->where('name_ar', 'عدن')->update(['delivery_price' => 500]);
    $pickupCourier = User::factory()->courier()->create();
    $deliveryCourier = User::factory()->courier()->create();
    $driver = User::factory()->driver()->create();
    $admin = User::factory()->admin()->create();

    // 1. The customer creates the shipment through the real API.
    $customerUser = User::factory()->create();
    Sanctum::actingAs($customerUser);
    $created = $this->postJson('/api/customer/shipments', [
        'recipient_name' => 'محمد عبدالله',
        'recipient_phone' => '777123456',
        'sender_branch_id' => $source->id,
        'receiver_branch_id' => $destination->id,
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
    $pickupCode = $shipment->verifications()
        ->where('verification_type', VerificationType::PickupFromCustomer)
        ->value('code');

    // 2. Pickup by courier, handover at the source branch.
    Sanctum::actingAs($admin);
    $this->postJson("/api/shipments/{$shipment->id}/assign-pickup-courier", [
        'user_id' => $pickupCourier->id,
    ])->assertOk();

    Sanctum::actingAs($pickupCourier);
    $branchCode = $this->postJson("/api/courier/tasks/{$shipment->id}/verify-pickup", [
        'code' => $pickupCode,
    ])->assertOk()->json('branch_confirmation_code');

    Sanctum::actingAs(tripsEmployeeFor($source));
    $deliveryCode = $this->postJson("/api/shipments/{$shipment->id}/verify-branch-handover", [
        'code' => $branchCode,
    ])->assertOk()->json('delivery_confirmation_code');

    // 3. A trip carries the shipment to the destination branch.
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

    // 4. The customer asks for home delivery to a saved address.
    $district = District::query()->create([
        'city_id' => $destination->city_id,
        'name_ar' => 'التواهي',
        'name_en' => 'Al Tawahi',
    ]);
    $address = CustomerAddress::query()->create([
        'customer_id' => $shipment->customer_id,
        'label' => 'المنزل',
        'city_id' => $destination->city_id,
        'district_id' => $district->id,
        'address_line' => 'شارع الملكة أروى، عمارة النور، شقة 4',
    ]);

    Sanctum::actingAs($customerUser);
    $this->postJson("/api/customer/shipments/{$shipment->id}/request-home-delivery", [
        'address_id' => $address->id,
    ])
        ->assertOk()
        ->assertJsonPath('shipment.status', 'at_destination_branch')
        ->assertJsonPath('shipment.delivery_fee', 500)
        ->assertJsonPath('shipment.delivery_address.source', 'saved')
        ->assertJsonPath('shipment.delivery_address.city_id', $destination->city_id)
        ->assertJsonPath('shipment.delivery_address.district_id', $district->id)
        ->assertJsonPath('shipment.delivery_address.city', 'عدن')
        ->assertJsonPath('shipment.delivery_address.district', 'التواهي');

    // 5. The destination branch assigns the delivery courier, who
    //    takes the shipment out and confirms delivery with the code.
    Sanctum::actingAs(tripsEmployeeFor($destination));
    $this->postJson("/api/shipments/{$shipment->id}/assign-delivery-courier", [
        'user_id' => $deliveryCourier->id,
    ])->assertOk();

    Sanctum::actingAs($deliveryCourier);
    $this->postJson("/api/courier/tasks/{$shipment->id}/start-delivery")
        ->assertOk()
        ->assertJsonPath('shipment.status', 'out_for_delivery');

    $this->postJson("/api/shipments/{$shipment->id}/verify-delivery", [
        'code' => $deliveryCode,
    ])
        ->assertOk()
        ->assertJsonPath('shipment.status', 'delivered');

    $shipment->refresh();
    expect($shipment->status->value)->toBe('delivered')
        ->and($shipment->trackingEvents()->where('status', 'at_destination_branch')->exists())->toBeTrue()
        ->and($shipment->trackingEvents()->where('status', 'out_for_delivery')->exists())->toBeTrue()
        ->and($shipment->trackingEvents()->where('status', 'delivered')->exists())->toBeTrue();
});
