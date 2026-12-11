<?php

use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\District;
use Database\Seeders\YemenDistrictsSeeder;
use Database\Seeders\YemenGovernoratesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the districts seeder creates all 333 districts with codes linked by FK', function () {
    $this->seed(YemenGovernoratesSeeder::class);
    $this->seed(YemenDistrictsSeeder::class);

    expect(City::query()->count())->toBe(22)
        ->and(District::query()->count())->toBe(333)
        ->and(District::query()->whereNotNull('code')->count())->toBe(333);

    // Per-governorate counts from the verified list.
    $counts = District::query()
        ->join('cities', 'districts.city_id', '=', 'cities.id')
        ->selectRaw('cities.code, count(*) as total')
        ->groupBy('cities.code')
        ->pluck('total', 'code');

    expect($counts['hajjah'])->toBe(31)
        ->and($counts['hadramawt'])->toBe(28)
        ->and($counts['socotra'])->toBe(2)
        ->and($counts['aden'])->toBe(8);

    // Approved name: Mukalla City under Hadramawt.
    $mukalla = District::query()
        ->where('code', 'mukalla_city')
        ->whereHas('city', fn ($q) => $q->where('code', 'hadramawt'))
        ->firstOrFail();
    expect($mukalla->name_ar)->toBe('مدينة المكلا')
        ->and($mukalla->name_en)->toBe('Mukalla City');

    // Every code is lowercase snake_case with no spaces.
    foreach (District::query()->pluck('code') as $code) {
        expect($code)->toMatch('/^[a-z0-9_]+$/');
    }

    // Every district is linked to an existing governorate by FK.
    expect(District::query()->whereDoesntHave('city')->count())->toBe(0);

    // Codes are unique within a governorate, not globally: `az_zahir`
    // exists in two different governorates.
    $azZahir = District::query()->where('code', 'az_zahir')->get();
    expect($azZahir)->toHaveCount(2)
        ->and($azZahir->pluck('city_id')->unique())->toHaveCount(2);
});

test('the districts seeder is idempotent and backfills codes', function () {
    $this->seed(YemenGovernoratesSeeder::class);

    // A district created before the code column existed (no code yet).
    $sanaa = City::query()->where('code', 'sanaa')->firstOrFail();
    District::create(['city_id' => $sanaa->id, 'name_ar' => 'همدان', 'name_en' => 'Hamdan']);

    $this->seed(YemenDistrictsSeeder::class);
    $this->seed(YemenDistrictsSeeder::class);

    expect(District::query()->count())->toBe(333)
        ->and(District::query()->where('name_ar', 'همدان')->count())->toBe(1)
        ->and(District::query()->where('name_ar', 'همدان')->value('code'))->toBe('hamdan');
});

test('the public reference endpoint returns districts with codes', function () {
    $this->seed(YemenGovernoratesSeeder::class);
    $this->seed(YemenDistrictsSeeder::class);

    $data = $this->getJson('/api/customer/reference/cities')
        ->assertOk()
        ->json('data');

    $hadramawt = collect($data)->firstWhere('code', 'hadramawt');
    expect($hadramawt)->not->toBeNull();

    $mukalla = collect($hadramawt['districts'])->firstWhere('code', 'mukalla_city');
    expect($mukalla)->not->toBeNull()
        ->and($mukalla['name_ar'])->toBe('مدينة المكلا');
});
