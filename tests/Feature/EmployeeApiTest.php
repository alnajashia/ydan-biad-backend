<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Database\Seeders\CustomerReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(CustomerReferenceSeeder::class);
    $this->taizBranch = Branch::query()->where('name', 'فرع تعز - المدينة')->firstOrFail();
    $this->sanaaBranch = Branch::query()->where('name', 'فرع صنعاء - حدة')->firstOrFail();
});

test('an admin can create an employee profile linked to an employee user', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $employeeUser = User::factory()->employee()->create();

    $this->postJson('/api/employees', [
        'user_id' => $employeeUser->id,
        'branch_id' => $this->taizBranch->id,
        'job_title' => 'receptionist',
        'employee_number' => 'EMP-1001',
    ])->assertCreated()
        ->assertJsonPath('employee.user_id', $employeeUser->id)
        ->assertJsonPath('employee.branch_id', $this->taizBranch->id)
        ->assertJsonPath('employee.job_title', 'receptionist')
        ->assertJsonPath('employee.employee_number', 'EMP-1001');

    $this->assertDatabaseHas('employees', [
        'user_id' => $employeeUser->id,
        'branch_id' => $this->taizBranch->id,
        'job_title' => 'receptionist',
    ]);
});

test('an employee profile is unique per user', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $employee = Employee::factory()->create();

    $this->postJson('/api/employees', [
        'user_id' => $employee->user_id,
        'branch_id' => $this->taizBranch->id,
        'job_title' => 'warehouse_keeper',
    ])->assertUnprocessable()->assertJsonValidationErrors('user_id');
});

test('creating an employee profile validates branch and job title', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $employeeUser = User::factory()->employee()->create();

    $this->postJson('/api/employees', [
        'user_id' => $employeeUser->id,
        'branch_id' => 99999,
        'job_title' => 'manager',
    ])->assertUnprocessable()->assertJsonValidationErrors(['branch_id', 'job_title']);
});

test('a non-admin cannot manage employee profiles', function () {
    Sanctum::actingAs(User::factory()->employee()->create());
    $employeeUser = User::factory()->employee()->create();

    $this->postJson('/api/employees', [
        'user_id' => $employeeUser->id,
        'branch_id' => $this->taizBranch->id,
        'job_title' => 'receptionist',
    ])->assertForbidden();

    $this->getJson('/api/employees')->assertForbidden();
});

test('an admin can list employees and filter by branch', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    Employee::factory()->create(['branch_id' => $this->taizBranch->id]);
    Employee::factory()->create(['branch_id' => $this->taizBranch->id]);
    Employee::factory()->create(['branch_id' => $this->sanaaBranch->id]);

    $this->getJson('/api/employees')
        ->assertOk()
        ->assertJsonCount(3, 'data');

    $this->getJson("/api/employees?branch_id={$this->taizBranch->id}")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.branch_id', $this->taizBranch->id);
});

test('an admin can update and delete an employee profile', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $employee = Employee::factory()->create(['branch_id' => $this->taizBranch->id]);

    $this->putJson("/api/employees/{$employee->id}", [
        'branch_id' => $this->sanaaBranch->id,
        'job_title' => 'branch_supervisor',
    ])->assertOk()
        ->assertJsonPath('employee.branch_id', $this->sanaaBranch->id)
        ->assertJsonPath('employee.job_title', 'branch_supervisor');

    $this->deleteJson("/api/employees/{$employee->id}")->assertOk();
    $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
});

test('an employee can read their own profile', function () {
    $employee = Employee::factory()->create(['branch_id' => $this->taizBranch->id]);
    Sanctum::actingAs($employee->user);

    $this->getJson('/api/employee/profile')
        ->assertOk()
        ->assertJsonPath('employee.id', $employee->id)
        ->assertJsonPath('employee.user_id', $employee->user_id)
        ->assertJsonPath('employee.branch_id', $this->taizBranch->id);
});

test('an employee without a profile gets a 404 on self read', function () {
    Sanctum::actingAs(User::factory()->employee()->create());

    $this->getJson('/api/employee/profile')->assertNotFound();
});

test('a customer cannot read an employee profile', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/employee/profile')->assertForbidden();
});
