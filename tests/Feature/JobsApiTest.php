<?php

use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Employees\Infrastructure\Persistence\Models\Job;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('the jobs table is seeded with the former enum titles', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson('/api/jobs')
        ->assertOk()
        ->assertJsonCount(3, 'data');

    $this->assertDatabaseHas('jobs', ['name' => 'موظف استقبال']);
    $this->assertDatabaseHas('jobs', ['name' => 'أمين مخزن']);
    $this->assertDatabaseHas('jobs', ['name' => 'مشرف فرع']);
});

test('an admin can create, show, update and delete a job', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $response = $this->postJson('/api/jobs', [
        'name' => 'مشرف مستودع',
    ])->assertCreated()
        ->assertJsonPath('job.name', 'مشرف مستودع');

    $jobId = $response->json('job.id');

    $this->getJson("/api/jobs/{$jobId}")
        ->assertOk()
        ->assertJsonPath('job.id', $jobId)
        ->assertJsonPath('job.name', 'مشرف مستودع');

    $this->patchJson("/api/jobs/{$jobId}", [
        'name' => 'مسؤول مستودع',
    ])->assertOk()
        ->assertJsonPath('job.name', 'مسؤول مستودع');

    $this->deleteJson("/api/jobs/{$jobId}")->assertOk();
    $this->assertDatabaseMissing('jobs', ['id' => $jobId]);
});

test('a job name is required and must be unique', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/jobs', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson('/api/jobs', ['name' => 'موظف استقبال'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');
});

test('a non-admin cannot manage jobs', function () {
    Sanctum::actingAs(User::factory()->employee()->create());

    $this->getJson('/api/jobs')->assertForbidden();

    $this->postJson('/api/jobs', ['name' => 'وظيفة جديدة'])->assertForbidden();
});

test('a guest cannot manage jobs', function () {
    $this->getJson('/api/jobs')->assertUnauthorized();
});

test('a job referenced by employees cannot be deleted', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $job = Job::factory()->create();
    Employee::factory()->create(['job_id' => $job->id]);

    $this->deleteJson("/api/jobs/{$job->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('job')
        ->assertJsonPath('errors.job.0', 'لا يمكن حذف هذه الوظيفة لأنها مرتبطة بموظفين حاليين.');

    $this->assertDatabaseHas('jobs', ['id' => $job->id]);
});

test('creating an employee with a nonexistent job fails validation', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $employeeUser = User::factory()->employee()->create();
    $employee = Employee::factory()->create();

    $this->postJson('/api/employees', [
        'user_id' => $employeeUser->id,
        'branch_id' => $employee->branch_id,
        'job_id' => 99999,
    ])->assertUnprocessable()->assertJsonValidationErrors('job_id');
});
