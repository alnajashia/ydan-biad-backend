<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use App\Features\Customers\Infrastructure\Persistence\Models\District;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Users\Infrastructure\Persistence\Models\PhoneVerification;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/*
|--------------------------------------------------------------------------
| Trips Feature Helpers
|--------------------------------------------------------------------------
|
| Shared builders for the trips feature tests (branches, branch employees
| and shipments in a given state), used by TripsTest and TripLifecycleTest.
|
*/

function tripsMakeBranch(string $cityAr, string $cityEn, string $name): Branch
{
    $city = City::query()
        ->firstOrCreate(['name_ar' => $cityAr], ['name_en' => $cityEn]);

    return Branch::query()->firstOrCreate(
        ['name' => $name],
        ['status' => 'active', 'city_id' => $city->id],
    );
}

function tripsSourceBranch(): Branch
{
    return tripsMakeBranch('صنعاء', 'Sanaa', 'فرع المصدر للرحلات');
}

function tripsDestinationBranch(): Branch
{
    return tripsMakeBranch('عدن', 'Aden', 'فرع الوجهة للرحلات');
}

function tripsThirdBranch(): Branch
{
    return tripsMakeBranch('تعز', 'Taiz', 'فرع ثالث للرحلات');
}

function tripsEmployeeFor(Branch $branch): User
{
    $user = User::factory()->employee()->create();
    Employee::factory()
        ->create(['user_id' => $user->id, 'branch_id' => $branch->id]);

    return $user;
}

function tripsShipment(
    Branch $source,
    Branch $destination,
    string $status = 'at_source_branch',
    float $weight = 2.0,
): Shipment {
    return Shipment::query()->create([
        'tracking_number' => 'YD-TRIP-'.strtoupper(uniqid()),
        'customer_id' => Customer::factory()->create()->id,
        'status' => $status,
        'recipient_name' => 'مستلم تجريبي',
        'recipient_phone' => '777000111',
        'sender_branch_id' => $source->id,
        'receiver_branch_id' => $destination->id,
        'total_weight' => $weight,
        'total_price' => 1500,
    ]);
}

/**
 * Run the pre-registration phone flow for a phone number and return the
 * verification token register accepts. The code is seeded directly (the
 * real code is random and only stored hashed); the verify call itself
 * goes through the public endpoint.
 */
function verifiedPhoneToken(string $phone = '777123456'): string
{
    PhoneVerification::query()->updateOrCreate(['phone' => $phone], [
        'code_hash' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(15),
        'last_sent_at' => now()->subMinutes(20),
        'attempts' => 0,
        'verified_at' => null,
        'verification_token_hash' => null,
        'token_expires_at' => null,
    ]);

    return test()->postJson('/api/auth/phone/verify', [
        'phone' => $phone,
        'code' => '123456',
    ])->assertOk()->json('verification_token');
}

/**
 * Pickup city/district ids for shipment payloads (required for
 * another_address since the 2026-12-16 pickup-assignment redesign).
 *
 * @return array{pickup_city_id: int, pickup_district_id: int}
 */
function pickupLocationPayload(string $cityAr = 'صنعاء', string $cityEn = 'Sanaa'): array
{
    $city = City::query()->firstOrCreate(['name_ar' => $cityAr], ['name_en' => $cityEn]);
    $district = District::query()->firstOrCreate(
        ['city_id' => $city->id, 'name_ar' => 'مديرية الاستلام'],
        ['name_en' => 'Pickup District'],
    );

    return ['pickup_city_id' => $city->id, 'pickup_district_id' => $district->id];
}
