<?php

use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function staffUserPayload(array $overrides = []): array
{
    return array_merge([
        'full_name' => 'Staff Member',
        'phone' => '777555444',
        'password' => 'password123',
        'gender' => 'male',
        'status' => 'active',
        'identity_type' => 'national_id',
        'identity_number' => '5554443330',
        'identity_front_image' => UploadedFile::fake()->image('front.jpg'),
        'identity_back_image' => UploadedFile::fake()->image('back.jpg'),
        'identity_expiry_date' => '2030-01-01',
    ], $overrides);
}

test('the role enum exposes courier and driver alongside the existing roles', function () {
    $values = array_map(fn (UserRole $role) => $role->value, UserRole::cases());

    expect($values)->toContain('admin', 'employee', 'customer', 'courier', 'driver');
});

test('an admin can create a courier user and the role is persisted', function () {
    Storage::fake('public');
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->post('/api/users', staffUserPayload(['role' => 'courier']))
        ->assertCreated()
        ->assertJsonPath('user.role', 'courier')
        ->assertJsonPath('user.status', 'active');

    $this->assertDatabaseHas('users', ['phone' => '777555444', 'role' => 'courier']);
});

test('an admin can create a driver user and the role is persisted', function () {
    Storage::fake('public');
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->post('/api/users', staffUserPayload(['role' => 'driver']))
        ->assertCreated()
        ->assertJsonPath('user.role', 'driver');

    $this->assertDatabaseHas('users', ['phone' => '777555444', 'role' => 'driver']);
});

test('an admin can change a user role to courier via update', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $user = User::factory()->create();

    $this->putJson("/api/users/{$user->id}", ['role' => 'courier'])
        ->assertOk()
        ->assertJsonPath('user.role', 'courier');

    $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'courier']);
});

test('an invalid role is rejected when an admin creates a user', function () {
    Storage::fake('public');
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->post('/api/users', staffUserPayload(['role' => 'manager']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('role');
});

test('public registration cannot create courier or driver accounts', function () {
    Storage::fake('public');

    $this->post('/api/register', [
        'full_name' => 'Public Signup',
        'phone' => '777666555',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'gender' => 'female',
        'identity_type' => 'passport',
        'identity_number' => 'P1234567',
        'identity_front_image' => UploadedFile::fake()->image('front.jpg'),
        'identity_back_image' => UploadedFile::fake()->image('back.jpg'),
        'identity_expiry_date' => '2030-01-01',
        'phone_verification_token' => verifiedPhoneToken('777666555'),
        'role' => 'driver',
    ])->assertCreated();

    $this->assertDatabaseHas('users', ['phone' => '777666555', 'role' => 'customer', 'status' => 'suspended']);
});

test('a courier account can log in', function () {
    User::factory()->courier()->create(['phone' => '777000111']);

    $this->postJson('/api/login', [
        'phone' => '777000111',
        'password' => 'password',
    ])->assertOk()->assertJsonPath('user.role', 'courier');
});
