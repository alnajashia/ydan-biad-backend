<?php

use App\Features\Customers\Infrastructure\Persistence\Models\City;
use Database\Seeders\YemenGovernoratesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the governorates seeder creates all 22 governorates with codes', function () {
    $this->seed(YemenGovernoratesSeeder::class);

    expect(City::query()->count())->toBe(22)
        ->and(City::query()->whereNotNull('code')->count())->toBe(22)
        ->and(City::query()->where('code', 'amanat_al_asimah')->exists())->toBeTrue()
        ->and(City::query()->where('code', 'socotra')->exists())->toBeTrue();

    $sanaa = City::query()->where('code', 'sanaa')->firstOrFail();
    expect($sanaa->name_ar)->toBe('صنعاء')
        ->and($sanaa->name_en)->toBe("Sana'a");

    $hudaydah = City::query()->where('code', 'al_hudaydah')->firstOrFail();
    expect($hudaydah->name_ar)->toBe('الحديدة')
        ->and($hudaydah->name_en)->toBe('Al Hudaydah');

    // Every code is lowercase snake_case with no spaces.
    foreach (City::query()->pluck('code') as $code) {
        expect($code)->toMatch('/^[a-z0-9_]+$/');
    }
});

test('the governorates seeder is idempotent and backfills codes', function () {
    // A city created before the code column existed (no code yet).
    City::create(['name_ar' => 'صنعاء', 'name_en' => 'Sanaa']);

    $this->seed(YemenGovernoratesSeeder::class);
    $this->seed(YemenGovernoratesSeeder::class);

    expect(City::query()->count())->toBe(22)
        ->and(City::query()->where('name_ar', 'صنعاء')->count())->toBe(1)
        ->and(City::query()->where('name_ar', 'صنعاء')->value('code'))->toBe('sanaa');
});
