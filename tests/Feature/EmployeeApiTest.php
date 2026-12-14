<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Employees\Infrastructure\Persistence\Models\Job;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Database\Seeders\CustomerReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(CustomerReferenceSeeder::class);
    $this->taizBranch = Branch::query()->where('name', 'فرع تعز - المدينة')->firstOrFail();
    $this->sanaaBranch = Branch::query()->where('name', 'فرع صنعاء - حدة')->firstOrFail();
    $this->receptionistJob = Job::query()->where('name', 'موظف استقبال')->firstOrFail();
});

test('an admin can create an employee profile linked to an employee user', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $employeeUser = User::factory()->employee()->create();

    $this->postJson('/api/employees', [
        'user_id' => $employeeUser->id,
        'branch_id' => $this->taizBranch->id,
        'job_id' => $this->receptionistJob->id,
        'employee_number' => 'EMP-1001',
    ])->assertCreated()
        ->assertJsonPath('employee.user_id', $employeeUser->id)
        ->assertJsonPath('employee.branch_id', $this->taizBranch->id)
        ->assertJsonPath('employee.job_id', $this->receptionistJob->id)
        ->assertJsonPath('employee.job.id', $this->receptionistJob->id)
        ->assertJsonPath('employee.job.name', 'موظف استقبال')
        ->assertJsonPath('employee.employee_number', 'EMP-1001');

    $this->assertDatabaseHas('employees', [
        'user_id' => $employeeUser->id,
        'branch_id' => $this->taizBranch->id,
        'job_id' => $this->receptionistJob->id,
    ]);
});

test('an employee profile is unique per user', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $employee = Employee::factory()->create();

    $this->postJson('/api/employees', [
        'user_id' => $employee->user_id,
        'branch_id' => $this->taizBranch->id,
        'job_id' => $this->receptionistJob->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('user_id');
});

test('creating an employee profile validates branch and job', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $employeeUser = User::factory()->employee()->create();

    $this->postJson('/api/employees', [
        'user_id' => $employeeUser->id,
        'branch_id' => 99999,
        'job_id' => 99999,
    ])->assertUnprocessable()->assertJsonValidationErrors(['branch_id', 'job_id']);
});

test('a non-admin cannot manage employee profiles', function () {
    Sanctum::actingAs(User::factory()->employee()->create());
    $employeeUser = User::factory()->employee()->create();

    $this->postJson('/api/employees', [
        'user_id' => $employeeUser->id,
        'branch_id' => $this->taizBranch->id,
        'job_id' => $this->receptionistJob->id,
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
    $supervisorJob = Job::query()->where('name', 'مدير فرع')->firstOrFail();

    $this->putJson("/api/employees/{$employee->id}", [
        'branch_id' => $this->sanaaBranch->id,
        'job_id' => $supervisorJob->id,
    ])->assertOk()
        ->assertJsonPath('employee.branch_id', $this->sanaaBranch->id)
        ->assertJsonPath('employee.job_id', $supervisorJob->id)
        ->assertJsonPath('employee.job.id', $supervisorJob->id)
        ->assertJsonPath('employee.job.name', 'مدير فرع');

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
        ->assertJsonPath('employee.branch_id', $this->taizBranch->id)
        ->assertJsonPath('employee.job_id', $employee->job_id)
        ->assertJsonPath('employee.job.name', $employee->job->name);
});

test('an employee without a profile gets a 404 on self read', function () {
    Sanctum::actingAs(User::factory()->employee()->create());

    $this->getJson('/api/employee/profile')->assertNotFound();
});

test('a customer cannot read an employee profile', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/employee/profile')->assertForbidden();
});

test('a branch manager profile is created without a branch, a regular employee is not', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $managerUser = User::factory()->branchManager()->create();
    $employeeUser = User::factory()->employee()->create();

    $this->postJson('/api/employees', [
        'user_id' => $managerUser->id,
        'job_id' => $this->receptionistJob->id,
    ])->assertCreated()
        ->assertJsonPath('employee.branch_id', null);

    $this->postJson('/api/employees', [
        'user_id' => $employeeUser->id,
        'job_id' => $this->receptionistJob->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('branch_id');
});

test('assigning a manager from the branch form fills his branch, removing him clears it', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $managerUser = User::factory()->branchManager()->create();

    $manager = $this->postJson('/api/employees', [
        'user_id' => $managerUser->id,
        'job_id' => $this->receptionistJob->id,
    ])->assertCreated()->json('employee');

    expect(Employee::query()->findOrFail($manager['id'])->branch_id)->toBeNull();

    // The branch form is where the manager is chosen for a branch.
    $this->patchJson("/api/branches/{$this->taizBranch->id}", [
        'manager_employee_id' => $manager['id'],
    ])->assertOk()
        ->assertJsonPath('branch.manager_employee_id', $manager['id']);

    expect(Employee::query()->findOrFail($manager['id'])->branch_id)
        ->toBe($this->taizBranch->id);

    $this->patchJson("/api/branches/{$this->taizBranch->id}", [
        'manager_employee_id' => null,
    ])->assertOk();

    expect(Employee::query()->findOrFail($manager['id'])->branch_id)->toBeNull();
});
