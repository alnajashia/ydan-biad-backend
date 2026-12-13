<?php

namespace Database\Seeders;

use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\District;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Employees\Infrastructure\Persistence\Models\Job;
use App\Features\Users\Domain\Enums\Gender;
use App\Features\Users\Domain\Enums\IdentityType;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Domain\Enums\UserStatus;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Test data for the owner to exercise the system end to end:
 * 10 branches in 10 different governorates (each in a different
 * district) + 10 branch employees, one per branch.
 *
 * Idempotent — safe to run more than once (branches match by name,
 * users by phone, employees by user).
 *
 * Login for every test employee: phone 777000101 … 777000110,
 * password "password" (same test password as the seeded admin).
 * Employees are role "employee" and account status "active", so they
 * can sign in immediately — no admin activation needed.
 *
 * Run: php artisan db:seed --class=TestBranchesAndEmployeesSeeder
 */
class TestBranchesAndEmployeesSeeder extends Seeder
{
    /**
     * @var array<int, array{branch: string, governorate_code: string, district_code: string, district_ar: string, latitude: float, longitude: float, employee: string, gender: Gender, phone: string, number: string}>
     */
    private array $rows = [
        [
            'branch' => 'فرع صنعاء',
            'governorate_code' => 'sanaa',
            'district_code' => 'hamdan',
            'district_ar' => 'همدان',
            'latitude' => 15.35,
            'longitude' => 44.21,
            'employee' => 'أحمد محمد الحداد',
            'gender' => Gender::Male,
            'phone' => '777000101',
            'number' => 'EMP-101',
        ],
        [
            'branch' => 'فرع أمانة العاصمة',
            'governorate_code' => 'amanat_al_asimah',
            'district_code' => 'as_sabain',
            'district_ar' => 'السبعين',
            'latitude' => 15.33,
            'longitude' => 44.20,
            'employee' => 'محمد علي السقاف',
            'gender' => Gender::Male,
            'phone' => '777000102',
            'number' => 'EMP-102',
        ],
        [
            'branch' => 'فرع عدن',
            'governorate_code' => 'aden',
            'district_code' => 'crater',
            'district_ar' => 'صيرة',
            'latitude' => 12.79,
            'longitude' => 45.02,
            'employee' => 'سالم أحمد باوزير',
            'gender' => Gender::Male,
            'phone' => '777000103',
            'number' => 'EMP-103',
        ],
        [
            'branch' => 'فرع تعز',
            'governorate_code' => 'taiz',
            'district_code' => 'al_mudhaffar',
            'district_ar' => 'المظفر',
            'latitude' => 13.58,
            'longitude' => 44.02,
            'employee' => 'عبدالله سعيد الحميري',
            'gender' => Gender::Male,
            'phone' => '777000104',
            'number' => 'EMP-104',
        ],
        [
            'branch' => 'فرع الحديدة',
            'governorate_code' => 'al_hudaydah',
            'district_code' => 'al_hali',
            'district_ar' => 'الحالي',
            'latitude' => 14.80,
            'longitude' => 42.95,
            'employee' => 'حسن محمد عثمان',
            'gender' => Gender::Male,
            'phone' => '777000105',
            'number' => 'EMP-105',
        ],
        [
            'branch' => 'فرع إب',
            'governorate_code' => 'ibb',
            'district_code' => 'al_dhihar',
            'district_ar' => 'الظهار',
            'latitude' => 13.97,
            'longitude' => 44.17,
            'employee' => 'علي أحمد المتوكل',
            'gender' => Gender::Male,
            'phone' => '777000106',
            'number' => 'EMP-106',
        ],
        [
            'branch' => 'فرع المكلا',
            'governorate_code' => 'hadramawt',
            'district_code' => 'mukalla_city',
            'district_ar' => 'مدينة المكلا',
            'latitude' => 14.54,
            'longitude' => 49.12,
            'employee' => 'خالد سالم باحويرث',
            'gender' => Gender::Male,
            'phone' => '777000107',
            'number' => 'EMP-107',
        ],
        [
            'branch' => 'فرع ذمار',
            'governorate_code' => 'dhamar',
            'district_code' => 'dhamar_city',
            'district_ar' => 'مدينة ذمار',
            'latitude' => 14.55,
            'longitude' => 44.40,
            'employee' => 'يحيى عبدالله المطري',
            'gender' => Gender::Male,
            'phone' => '777000108',
            'number' => 'EMP-108',
        ],
        [
            'branch' => 'فرع حجة',
            'governorate_code' => 'hajjah',
            'district_code' => 'hajjah_city',
            'district_ar' => 'مدينة حجة',
            'latitude' => 15.69,
            'longitude' => 43.60,
            'employee' => 'ناصر محمد الحجاجي',
            'gender' => Gender::Male,
            'phone' => '777000109',
            'number' => 'EMP-109',
        ],
        [
            'branch' => 'فرع مأرب',
            'governorate_code' => 'marib',
            'district_code' => 'marib_city',
            'district_ar' => 'مدينة مأرب',
            'latitude' => 15.42,
            'longitude' => 45.32,
            'employee' => 'فاطمة أحمد الشريف',
            'gender' => Gender::Female,
            'phone' => '777000110',
            'number' => 'EMP-110',
        ],
    ];

    public function run(): void
    {
        // Reference data first — both seeders are idempotent.
        $this->call(YemenGovernoratesSeeder::class);
        $this->call(YemenDistrictsSeeder::class);

        $job = Job::query()->firstOrCreate(['name' => 'موظف استقبال']);

        foreach ($this->rows as $index => $row) {
            $city = City::query()->where('code', $row['governorate_code'])->firstOrFail();

            $district = District::query()
                ->where('code', $row['district_code'])
                ->where('city_id', $city->id)
                ->firstOrFail();

            $branch = Branch::query()->updateOrCreate(
                ['name' => $row['branch']],
                [
                    'status' => BranchStatus::Active,
                    'delivery_price' => 500,
                    'address_details' => "الشارع الرئيسي، مديرية {$row['district_ar']}",
                    'latitude' => $row['latitude'],
                    'longitude' => $row['longitude'],
                    'city_id' => $city->id,
                    'district_id' => $district->id,
                ],
            );

            $user = User::query()->updateOrCreate(
                ['phone' => $row['phone']],
                [
                    'full_name' => $row['employee'],
                    'password' => Hash::make('password'),
                    'gender' => $row['gender'],
                    'status' => UserStatus::Active,
                    'identity_type' => IdentityType::NationalId,
                    'identity_number' => '1000000'.(101 + $index),
                    'identity_front_image' => 'identity/front.jpg',
                    'identity_back_image' => 'identity/back.jpg',
                    'identity_expiry_date' => '2030-01-01',
                    'account_verified_at' => now(),
                    'role' => UserRole::Employee,
                ],
            );

            Employee::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'branch_id' => $branch->id,
                    'job_id' => $job->id,
                    'employee_number' => $row['number'],
                ],
            );
        }

        // Working days (Sat–Thu 08:00–16:00, Fri closed) for the new branches.
        $this->call(BranchScheduleSeeder::class);
    }
}
