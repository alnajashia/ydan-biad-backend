<?php

use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerAddress;
use App\Features\Customers\Infrastructure\Persistence\Models\District;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * Two cities with one district each, for the address tests.
 *
 * @return array{City, District, City, District}
 */
function savedAddressPlaces(): array
{
    $aden = City::query()->create(['name_ar' => 'عدن', 'name_en' => 'Aden', 'code' => 'aden']);
    $tawahi = District::query()->create([
        'city_id' => $aden->id,
        'name_ar' => 'التواهي',
        'name_en' => 'Al Tawahi',
        'code' => 'al_tawahi',
    ]);
    $sanaa = City::query()->create(['name_ar' => 'صنعاء', 'name_en' => "Sana'a", 'code' => 'sanaa']);
    $hamdan = District::query()->create([
        'city_id' => $sanaa->id,
        'name_ar' => 'همدان',
        'name_en' => 'Hamdan',
        'code' => 'hamdan',
    ]);

    return [$aden, $tawahi, $sanaa, $hamdan];
}

test('a customer stores a saved address by city and district ids', function () {
    [$aden, $tawahi] = savedAddressPlaces();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/customer/addresses', [
        'label' => 'المنزل',
        'city_id' => $aden->id,
        'district_id' => $tawahi->id,
        'address_line' => 'شارع الملكة أروى، عمارة النور، شقة 4',
        'latitude' => 12.7855,
        'longitude' => 45.0187,
        'is_default' => true,
    ])
        ->assertCreated()
        ->assertJsonPath('address.city_id', $aden->id)
        ->assertJsonPath('address.district_id', $tawahi->id)
        ->assertJsonPath('address.city_code', 'aden')
        ->assertJsonPath('address.district_code', 'al_tawahi')
        ->assertJsonPath('address.address_line', 'شارع الملكة أروى، عمارة النور، شقة 4')
        ->assertJsonMissingPath('address.city')
        ->assertJsonMissingPath('address.district');

    $this->assertDatabaseHas('customer_addresses', [
        'city_id' => $aden->id,
        'district_id' => $tawahi->id,
        'address_line' => 'شارع الملكة أروى، عمارة النور، شقة 4',
    ]);
});

test('storing an address without a city id fails', function () {
    [$aden, $tawahi] = savedAddressPlaces();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/customer/addresses', [
        'label' => 'المنزل',
        'district_id' => $tawahi->id,
        'address_line' => 'عنوان ما',
    ])->assertUnprocessable()->assertJsonValidationErrors('city_id');
});

test('storing an address with a district from another city fails', function () {
    [$aden, $tawahi, $sanaa, $hamdan] = savedAddressPlaces();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/customer/addresses', [
        'label' => 'المنزل',
        'city_id' => $aden->id,
        'district_id' => $hamdan->id,
        'address_line' => 'عنوان ما',
    ])->assertUnprocessable()->assertJsonValidationErrors('district_id');
});

test('a customer lists their saved addresses with ids and codes', function () {
    [$aden, $tawahi] = savedAddressPlaces();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/customer/addresses', [
        'label' => 'المنزل',
        'city_id' => $aden->id,
        'district_id' => $tawahi->id,
        'address_line' => 'شارع الملكة أروى',
    ])->assertCreated();

    $this->getJson('/api/customer/addresses')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.city_id', $aden->id)
        ->assertJsonPath('data.0.district_id', $tawahi->id)
        ->assertJsonPath('data.0.city_code', 'aden')
        ->assertJsonPath('data.0.district_code', 'al_tawahi');
});

test('a customer updates a saved address to another city', function () {
    [$aden, $tawahi, $sanaa, $hamdan] = savedAddressPlaces();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $addressId = $this->postJson('/api/customer/addresses', [
        'label' => 'المنزل',
        'city_id' => $aden->id,
        'district_id' => $tawahi->id,
        'address_line' => 'شارع الملكة أروى',
    ])->assertCreated()->json('address.id');

    $this->putJson("/api/customer/addresses/{$addressId}", [
        'label' => 'المنزل',
        'city_id' => $sanaa->id,
        'district_id' => $hamdan->id,
        'address_line' => 'شارع حدة',
    ])
        ->assertOk()
        ->assertJsonPath('address.city_id', $sanaa->id)
        ->assertJsonPath('address.district_id', $hamdan->id)
        ->assertJsonPath('address.city_code', 'sanaa')
        ->assertJsonPath('address.address_line', 'شارع حدة');

    expect(CustomerAddress::query()->find($addressId)->city_id)->toBe($sanaa->id);
});

test('a customer deletes a saved address', function () {
    [$aden, $tawahi] = savedAddressPlaces();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $addressId = $this->postJson('/api/customer/addresses', [
        'label' => 'المنزل',
        'city_id' => $aden->id,
        'district_id' => $tawahi->id,
        'address_line' => 'شارع الملكة أروى',
    ])->assertCreated()->json('address.id');

    $this->deleteJson("/api/customer/addresses/{$addressId}")->assertOk();

    expect(CustomerAddress::query()->find($addressId))->toBeNull();
});
