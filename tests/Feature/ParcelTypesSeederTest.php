<?php

use App\Features\Customers\Infrastructure\Persistence\Models\ParcelTypeModel;
use Database\Seeders\ParcelTypesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the parcel types seeder creates the standard catalog the app fetches', function () {
    $this->seed(ParcelTypesSeeder::class);

    expect(ParcelTypeModel::query()->count())->toBe(11)
        ->and(ParcelTypeModel::query()->where('code', 'documents')->firstOrFail()->name_ar)->toBe('مستندات')
        ->and(ParcelTypeModel::query()->where('code', 'electronics')->firstOrFail()->name_en)->toBe('Electronics');

    // Every code is lowercase snake_case with no spaces.
    foreach (ParcelTypeModel::query()->pluck('code') as $code) {
        expect($code)->toMatch('/^[a-z0-9_]+$/');
    }

    // Idempotent: re-running adds nothing.
    $this->seed(ParcelTypesSeeder::class);
    expect(ParcelTypeModel::query()->count())->toBe(11);

    // The public reference endpoint serves the seeded catalog, which
    // is what the customer app renders as tiles (no hard-coded list).
    $this->getJson('/api/customer/reference/parcel-types')
        ->assertOk()
        ->assertJsonCount(11, 'data')
        ->assertJsonPath('data.0.code', 'documents');
});
