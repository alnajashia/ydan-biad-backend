<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\ShippingPrice;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->cityA = City::create(['name_ar' => 'صنعاء', 'name_en' => 'Sanaa']);
    $this->cityB = City::create(['name_ar' => 'تعز', 'name_en' => 'Taiz']);
});

function createShipmentForTotal(User $customer, Branch $sender, Branch $receiver, float $weight): float
{
    Sanctum::actingAs($customer);

    $response = test()->postJson('/api/customer/shipments', [
        'recipient_name' => 'محمد عبدالله',
        'recipient_phone' => '777123456',
        'sender_branch_id' => $sender->id,
        'receiver_branch_id' => $receiver->id,
        'pickup_method' => 'another_address',
        'pickup_address' => 'صنعاء - شارع الزبيري',
        'pickup_date' => '2026-12-10',
        'pickup_slot' => 'afternoon',
        'parcels' => [
            [
                'type' => 'documents',
                'description' => 'ملفات',
                'item_count' => 1,
                'weight' => $weight,
                'is_fragile' => false,
                'has_chemicals' => false,
            ],
        ],
    ])->assertCreated();

    return (float) $response->json('shipment.total_price');
}

test('an admin can create, list, show, update, and delete a shipping price', function () {
    Sanctum::actingAs($this->admin);

    $created = $this->postJson('/api/prices', [
        'source_city_id' => $this->cityA->id,
        'destination_city_id' => $this->cityB->id,
        'price' => 3500,
        'price_per_kg' => 400,
    ])->assertCreated()
        ->assertJsonPath('price.source_city_id', $this->cityA->id)
        ->assertJsonPath('price.destination_city_id', $this->cityB->id)
        ->json('price');

    expect((float) $created['price'])->toBe(3500.0)
        ->and((float) $created['price_per_kg'])->toBe(400.0);

    $this->getJson('/api/prices')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/prices?source_city_id={$this->cityB->id}")->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/prices/{$created['id']}")->assertOk()->assertJsonPath('price.id', $created['id']);

    $this->patchJson("/api/prices/{$created['id']}", ['price' => 4000])
        ->assertOk()
        ->assertJsonPath('price.price', 4000);

    $this->deleteJson("/api/prices/{$created['id']}")->assertOk();
    $this->getJson("/api/prices/{$created['id']}")->assertNotFound();
});

test('a city pair can only have one shipping price', function () {
    Sanctum::actingAs($this->admin);
    ShippingPrice::create([
        'source_city_id' => $this->cityA->id,
        'destination_city_id' => $this->cityB->id,
        'price' => 3500,
    ]);
    $other = ShippingPrice::create([
        'source_city_id' => $this->cityA->id,
        'destination_city_id' => $this->cityA->id,
        'price' => 1500,
    ]);

    $this->postJson('/api/prices', [
        'source_city_id' => $this->cityA->id,
        'destination_city_id' => $this->cityB->id,
        'price' => 9999,
    ])->assertUnprocessable()->assertJsonValidationErrors('source_city_id');

    // Moving the same-city price onto the existing pair conflicts as well.
    $this->patchJson("/api/prices/{$other->id}", [
        'destination_city_id' => $this->cityB->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('source_city_id');
});

test('non-admin users cannot manage shipping prices', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/prices', [
        'source_city_id' => $this->cityA->id,
        'destination_city_id' => $this->cityB->id,
        'price' => 1000,
    ])->assertForbidden();
});

test('shipment totals follow the admin-managed per-kg pricing formula', function () {
    $sender = Branch::create([
        'name' => 'فرع الإرسال', 'status' => 'active', 'delivery_price' => 0, 'city_id' => $this->cityA->id,
    ]);
    $receiver = Branch::create([
        'name' => 'فرع الاستلام', 'status' => 'active', 'delivery_price' => 0, 'city_id' => $this->cityB->id,
    ]);
    $customer = User::factory()->create();

    // Route price 1000 + 200 per kg, created through the admin API.
    Sanctum::actingAs($this->admin);
    $price = $this->postJson('/api/prices', [
        'source_city_id' => $this->cityA->id,
        'destination_city_id' => $this->cityB->id,
        'price' => 1000,
        'price_per_kg' => 200,
    ])->assertCreated()->json('price');

    // 1000 + 200 × 3kg + 0 delivery fee = 1600
    expect(createShipmentForTotal($customer, $sender, $receiver, 3.0))->toBe(1600.0);

    // The receiver branch delivery fee is added on top: 1000 + 600 + 500 = 2100
    Sanctum::actingAs($this->admin);
    $this->patchJson("/api/branches/{$receiver->id}", ['delivery_price' => 500])->assertOk();
    expect(createShipmentForTotal($customer, $sender, $receiver, 3.0))->toBe(2100.0);

    // Changing the admin per-kg rate changes new shipment totals: 1000 + 300 × 3 + 0 = 1900
    Sanctum::actingAs($this->admin);
    $this->patchJson("/api/prices/{$price['id']}", ['price_per_kg' => 300])->assertOk();
    $this->patchJson("/api/branches/{$receiver->id}", ['delivery_price' => 0])->assertOk();
    expect(createShipmentForTotal($customer, $sender, $receiver, 3.0))->toBe(1900.0);
});

test('shipment pricing falls back to defaults when no price row matches the route', function () {
    $sender = Branch::create([
        'name' => 'فرع مصدر', 'status' => 'active', 'delivery_price' => 0, 'city_id' => $this->cityA->id,
    ]);
    $receiver = Branch::create([
        'name' => 'فرع وجهة', 'status' => 'active', 'delivery_price' => 0, 'city_id' => $this->cityB->id,
    ]);
    $customer = User::factory()->create();

    // No shipping_prices row: 2500 route fallback + 500 × 2kg = 3500
    expect(createShipmentForTotal($customer, $sender, $receiver, 2.0))->toBe(3500.0);
});

test('a price row without a per-kg rate uses the default per-kg rate', function () {
    $sender = Branch::create([
        'name' => 'فرع مصدر ٢', 'status' => 'active', 'delivery_price' => 0, 'city_id' => $this->cityA->id,
    ]);
    $receiver = Branch::create([
        'name' => 'فرع وجهة ٢', 'status' => 'active', 'delivery_price' => 0, 'city_id' => $this->cityB->id,
    ]);
    ShippingPrice::create([
        'source_city_id' => $this->cityA->id,
        'destination_city_id' => $this->cityB->id,
        'price' => 1000,
        'price_per_kg' => null,
    ]);
    $customer = User::factory()->create();

    // 1000 + 500 (default per-kg) × 2kg = 2000
    expect(createShipmentForTotal($customer, $sender, $receiver, 2.0))->toBe(2000.0);
});
