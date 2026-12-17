<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\District;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Employees\Infrastructure\Persistence\Models\Job;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('branch profile reads delivery price and manager live from their single sources', function () {
    $city = City::create(['name_ar' => 'تعز', 'name_en' => 'Taiz']);
    $district = District::create(['city_id' => $city->id, 'name_ar' => 'القاهرة', 'name_en' => 'Al Qahirah']);
    // Branch created while neither city nor district had a price,
    // and with a stale manager cache pointing nowhere.
    $branch = Branch::create([
        'name' => 'فرع تعز', 'status' => 'active',
        'city_id' => $city->id, 'district_id' => $district->id,
    ]);
    $managerJob = Job::firstOrCreate(['name' => 'مدير فرع']);
    $managerUser = User::factory()->create(['full_name' => 'مدير الفرع', 'phone' => '777111222']);
    $manager = Employee::factory()->create([
        'user_id' => $managerUser->id, 'branch_id' => $branch->id, 'job_id' => $managerJob->id,
    ]);
    // Cache deliberately wrong/absent: profile must ignore it.
    $branch->update(['manager_employee_id' => null]);

    // Admin later adds city + district prices.
    $city->update(['delivery_price' => 1000]);
    $district->update(['delivery_price' => 700]);

    Sanctum::actingAs($managerUser);
    $this->getJson('/api/branch-manager/branch-profile')
        ->assertOk()
        ->assertJsonPath('branch.delivery_price', 700)
        ->assertJsonPath('branch.delivery_price_source', 'district')
        ->assertJsonPath('branch.manager.employee_id', $manager->id)
        ->assertJsonPath('branch.manager.full_name', 'مدير الفرع')
        ->assertJsonPath('branch.manager.phone', '777111222')
        ->assertJsonPath('branch.city_name', 'تعز')
        ->assertJsonPath('branch.district_name', 'القاهرة');

    // District price removed -> city price, live.
    $district->update(['delivery_price' => null]);
    $this->getJson('/api/branch-manager/branch-profile')
        ->assertOk()
        ->assertJsonPath('branch.delivery_price', 1000)
        ->assertJsonPath('branch.delivery_price_source', 'city');
});

test('branch profile is own-branch only and 404 without an employee record', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/branch-manager/branch-profile')->assertNotFound();
});
