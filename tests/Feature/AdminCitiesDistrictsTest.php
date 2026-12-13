<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\District;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Database\Seeders\YemenDistrictsSeeder;
use Database\Seeders\YemenGovernoratesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    Sanctum::actingAs($this->admin);
});

test('an admin can create a city with a code, and codes must be unique snake_case', function () {
    $created = $this->postJson('/api/cities', [
        'name_ar' => 'عدن',
        'name_en' => 'Aden',
        'code' => 'aden',
    ])->assertCreated()
        ->assertJsonPath('city.code', 'aden')
        ->json('city');

    $this->getJson("/api/cities/{$created['id']}")->assertOk()->assertJsonPath('city.code', 'aden');

    // Duplicate code is rejected.
    $this->postJson('/api/cities', ['name_ar' => 'أخرى', 'name_en' => 'Other', 'code' => 'aden'])
        ->assertUnprocessable()->assertJsonValidationErrors('code');

    // Codes with spaces or capitals are rejected.
    $this->postJson('/api/cities', ['name_ar' => 'ثالثة', 'name_en' => 'Third', 'code' => 'Al Hudaydah'])
        ->assertUnprocessable()->assertJsonValidationErrors('code');
});

test('an admin can create, list, show, update, and delete a city', function () {
    $created = $this->postJson('/api/cities', [
        'name_ar' => 'عدن',
        'name_en' => 'Aden',
    ])->assertCreated()
        ->assertJsonPath('city.name_ar', 'عدن')
        ->assertJsonPath('city.name_en', 'Aden')
        ->json('city');

    $this->getJson('/api/cities')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/cities/{$created['id']}")->assertOk()->assertJsonPath('city.id', $created['id']);

    $this->patchJson("/api/cities/{$created['id']}", ['name_en' => 'Aden City'])
        ->assertOk()
        ->assertJsonPath('city.name_en', 'Aden City');

    $this->deleteJson("/api/cities/{$created['id']}")->assertOk();
    $this->getJson("/api/cities/{$created['id']}")->assertNotFound();
});

test('city names must be unique in both languages', function () {
    City::create(['name_ar' => 'إب', 'name_en' => 'Ibb']);

    $this->postJson('/api/cities', ['name_ar' => 'إب', 'name_en' => 'Other'])
        ->assertUnprocessable()->assertJsonValidationErrors('name_ar');

    $this->postJson('/api/cities', ['name_ar' => 'أخرى', 'name_en' => 'Ibb'])
        ->assertUnprocessable()->assertJsonValidationErrors('name_en');
});

test('a city with districts cannot be deleted', function () {
    $city = City::create(['name_ar' => 'الحديدة', 'name_en' => 'Hodeidah']);
    District::create(['city_id' => $city->id, 'name_ar' => 'الحوك']);

    $this->deleteJson("/api/cities/{$city->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('city');

    $this->assertDatabaseHas('cities', ['id' => $city->id]);
});

test('a city with branches cannot be deleted', function () {
    $city = City::create(['name_ar' => 'المكلا', 'name_en' => 'Mukalla']);
    Branch::create(['name' => 'فرع المكلا', 'status' => 'active', 'city_id' => $city->id]);

    $this->deleteJson("/api/cities/{$city->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('city');

    $this->assertDatabaseHas('cities', ['id' => $city->id]);
});

test('an admin can create a district with a code, and codes are unique per city', function () {
    $city = City::create(['name_ar' => 'صنعاء', 'name_en' => 'Sanaa', 'code' => 'sanaa']);
    $otherCity = City::create(['name_ar' => 'تعز', 'name_en' => 'Taiz', 'code' => 'taiz']);

    $created = $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'name_ar' => 'معين',
        'name_en' => 'Maeen',
        'code' => 'maeen',
    ])->assertCreated()
        ->assertJsonPath('district.code', 'maeen')
        ->json('district');

    $this->getJson("/api/districts/{$created['id']}")->assertOk()->assertJsonPath('district.code', 'maeen');

    // Same code in the same city is rejected.
    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'name_ar' => 'أخرى',
        'code' => 'maeen',
    ])->assertUnprocessable()->assertJsonValidationErrors('code');

    // Same code in a different city is allowed (codes are unique per city).
    $this->postJson('/api/districts', [
        'city_id' => $otherCity->id,
        'name_ar' => 'معين',
        'code' => 'maeen',
    ])->assertCreated();

    // Codes with spaces or capitals are rejected.
    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'name_ar' => 'ثالثة',
        'code' => 'Maeen District',
    ])->assertUnprocessable()->assertJsonValidationErrors('code');

    // Code can be updated.
    $this->patchJson("/api/districts/{$created['id']}", ['code' => 'maeen_city'])
        ->assertOk()
        ->assertJsonPath('district.code', 'maeen_city');
});

test('an admin can manage districts within a city', function () {
    $city = City::create(['name_ar' => 'صنعاء', 'name_en' => 'Sanaa']);
    $otherCity = City::create(['name_ar' => 'تعز', 'name_en' => 'Taiz']);

    $created = $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'name_ar' => 'معين',
        'name_en' => 'Maeen',
    ])->assertCreated()
        ->assertJsonPath('district.city_id', $city->id)
        ->assertJsonPath('district.name_ar', 'معين')
        ->json('district');

    // Same Arabic name is allowed in a different city, but not twice in the same city.
    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'name_ar' => 'معين',
    ])->assertUnprocessable()->assertJsonValidationErrors('name_ar');

    $this->postJson('/api/districts', [
        'city_id' => $otherCity->id,
        'name_ar' => 'معين',
    ])->assertCreated();

    $this->getJson("/api/districts?city_id={$city->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->patchJson("/api/districts/{$created['id']}", ['name_en' => 'Maeen District'])
        ->assertOk()
        ->assertJsonPath('district.name_en', 'Maeen District');

    $this->deleteJson("/api/districts/{$created['id']}")->assertOk();
    $this->getJson("/api/districts/{$created['id']}")->assertNotFound();
});

test('non-admin users cannot manage cities or districts', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/cities', ['name_ar' => 'ذمار', 'name_en' => 'Dhamar'])->assertForbidden();
    $this->postJson('/api/districts', ['city_id' => 1, 'name_ar' => 'جهران'])->assertForbidden();
});

test('districts can be filtered by city and the list order is stable', function () {
    $this->seed(YemenGovernoratesSeeder::class);
    $this->seed(YemenDistrictsSeeder::class);

    $taiz = City::query()->where('code', 'taiz')->firstOrFail();
    $hudaydah = City::query()->where('code', 'al_hudaydah')->firstOrFail();

    // Server-side filter returns ALL of the city's districts, not
    // just the ones that happen to sit in the first page.
    $this->getJson("/api/districts?city_id={$taiz->id}&per_page=100")
        ->assertOk()
        ->assertJsonCount(23, 'data')
        ->assertJsonPath('meta.total', 23);

    $this->getJson("/api/districts?city_id={$hudaydah->id}&per_page=100")
        ->assertOk()
        ->assertJsonCount(26, 'data')
        ->assertJsonPath('meta.total', 26);

    // The unfiltered list is stably ordered by city then id, so the
    // first page is deterministic across databases.
    $page = $this->getJson('/api/districts?per_page=100')->assertOk()->json('data');
    $cityIds = collect($page)->pluck('city_id')->all();
    $sorted = $cityIds;
    sort($sorted);
    expect($cityIds)->toBe($sorted);
});
