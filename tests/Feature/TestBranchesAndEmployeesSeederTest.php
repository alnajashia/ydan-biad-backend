<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Database\Seeders\TestBranchesAndEmployeesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('test branches and employees seeder creates ten branches and ten employees', function () {
    $this->seed(TestBranchesAndEmployeesSeeder::class);

    expect(Branch::query()->count())->toBe(10)
        ->and(Employee::query()->count())->toBe(10)
        ->and(User::query()->where('role', 'employee')->count())->toBe(10);

    // Every branch sits in a different governorate and a different district.
    expect(Branch::query()->distinct()->count('city_id'))->toBe(10)
        ->and(Branch::query()->distinct()->count('district_id'))->toBe(10);

    // Every employee belongs to exactly one branch and is active.
    $employee = Employee::query()->with(['user', 'branch'])->firstOrFail();

    expect($employee->user->status->value)->toBe('active')
        ->and($employee->branch)->not->toBeNull()
        ->and($employee->job->name)->toBe('موظف استقبال');
});

test('test branches and employees seeder is idempotent', function () {
    $this->seed(TestBranchesAndEmployeesSeeder::class);
    $this->seed(TestBranchesAndEmployeesSeeder::class);

    expect(Branch::query()->count())->toBe(10)
        ->and(Employee::query()->count())->toBe(10)
        ->and(User::query()->where('role', 'employee')->count())->toBe(10);
});

test('a seeded employee can log in with the documented test password', function () {
    $this->seed(TestBranchesAndEmployeesSeeder::class);

    $response = $this->postJson('/api/login', [
        'phone' => '777000101',
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonPath('user.role', 'employee')
        ->assertJsonStructure(['access_token', 'refresh_token']);
});

test('seeded branches carry working days', function () {
    $this->seed(TestBranchesAndEmployeesSeeder::class);

    $branch = Branch::query()->firstOrFail();

    expect($branch->workingDays()->count())->toBe(7);
});
