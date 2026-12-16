<?php

use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Permissions\Application\Services\PermissionService;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('role defaults preserve previous access', function () {
    $employee = User::factory()->employee()->create();
    Employee::factory()->create(['user_id' => $employee->id]);
    Sanctum::actingAs($employee);
    // Employee could search branch shipments, never manage users/prices.
    $this->getJson('/api/employee/profile')->assertOk();
    $this->getJson('/api/users')->assertForbidden();
    $this->getJson('/api/prices')->assertForbidden();

    $manager = User::factory()->branchManager()->create();
    Employee::factory()->create(['user_id' => $manager->id]);
    Sanctum::actingAs($manager);
    $this->getJson('/api/employees')->assertOk();
    $this->getJson('/api/users')->assertForbidden();

    $keeper = User::factory()->warehouseKeeper()->create();
    Sanctum::actingAs($keeper);
    $this->getJson('/api/warehouse/transfers')->assertOk();
    $this->getJson('/api/employees')->assertForbidden();
});

test('admin bypasses every permission', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson('/api/users')->assertOk();
    $this->getJson('/api/admin/permissions')
        ->assertOk()
        ->assertJsonStructure(['permissions' => [['code', 'label_ar', 'group']], 'role_defaults']);
});

test('revoking a permission from an employee is enforced', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->employee()->create();
    Employee::factory()->create(['user_id' => $employee->id]);

    Sanctum::actingAs($admin);
    $this->putJson("/api/admin/users/{$employee->id}/permissions", [
        'overrides' => ['employee.self' => false],
    ])->assertOk();
    expect($this->getJson("/api/admin/users/{$employee->id}/permissions")->json('effective')['employee.self'])->toBeFalse();

    Sanctum::actingAs($employee);
    $this->getJson('/api/employee/profile')->assertForbidden();
});

test('granting a permission beyond the role default is enforced', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->employee()->create();
    Employee::factory()->create(['user_id' => $employee->id]);

    Sanctum::actingAs($employee);
    $this->getJson('/api/prices')->assertForbidden();

    Sanctum::actingAs($admin);
    $this->putJson("/api/admin/users/{$employee->id}/permissions", [
        'overrides' => ['prices.manage' => true],
    ])->assertOk();

    Sanctum::actingAs($employee);
    $this->getJson('/api/prices')->assertOk();
});

test('clearing an override restores the role default', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->employee()->create();
    Employee::factory()->create(['user_id' => $employee->id]);

    Sanctum::actingAs($admin);
    $this->putJson("/api/admin/users/{$employee->id}/permissions", [
        'overrides' => ['employee.self' => false],
    ])->assertOk();
    $this->putJson("/api/admin/users/{$employee->id}/permissions", [
        'overrides' => ['employee.self' => null],
    ])->assertOk();
    $state = $this->getJson("/api/admin/users/{$employee->id}/permissions")->json();
    expect($state['effective']['employee.self'])->toBeTrue()
        ->and($state['overrides'])->toBe([]);

    Sanctum::actingAs($employee);
    $this->getJson('/api/employee/profile')->assertOk();
});

test('only admins manage permissions and me endpoint reports effective set', function () {
    $employee = User::factory()->employee()->create();
    Employee::factory()->create(['user_id' => $employee->id]);
    Sanctum::actingAs($employee);

    $this->getJson('/api/admin/permissions')->assertForbidden();
    $this->putJson("/api/admin/users/{$employee->id}/permissions", [
        'overrides' => ['prices.manage' => true],
    ])->assertForbidden();

    $mine = $this->getJson('/api/me/permissions')->assertOk()->json();
    expect($mine['role'])->toBe('employee')
        ->and($mine['permissions']['shipments.view'])->toBeTrue()
        ->and($mine['permissions']['prices.manage'])->toBeFalse();
});

test('permission service resolves override over role default', function () {
    $service = app(PermissionService::class);
    $manager = User::factory()->branchManager()->create();

    expect($service->has($manager, 'employees.view'))->toBeTrue()
        ->and($service->has($manager, 'users.view'))->toBeFalse()
        ->and($service->has(null, 'employees.view'))->toBeFalse();
});
