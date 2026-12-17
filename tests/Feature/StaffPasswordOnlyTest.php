<?php

use App\Features\Customers\Infrastructure\Persistence\Models\SmsMessage;
use App\Features\Users\Infrastructure\Persistence\Models\PasswordResetCode;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('staff cannot edit their own personal data even with users.edit granted', function () {
    $manager = User::factory()->branchManager()->create();
    DB::table('user_permissions')->insert([
        'user_id' => $manager->id,
        'permission_code' => 'users.edit',
        'granted' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    Sanctum::actingAs($manager);

    $this->putJson("/api/users/{$manager->id}", ['full_name' => 'اسم جديد'])
        ->assertForbidden();

    expect($manager->fresh()->full_name)->not->toBe('اسم جديد');
});

test('staff can change only their password with the current password', function () {
    $employee = User::factory()->employee()->create(['phone' => '777111222']);
    Sanctum::actingAs($employee);

    $this->postJson('/api/me/password', [
        'current_password' => 'wrong-password',
        'new_password' => 'newpassword123',
        'new_password_confirmation' => 'newpassword123',
    ])->assertUnprocessable();

    $this->postJson('/api/me/password', [
        'current_password' => 'password',
        'new_password' => 'newpassword123',
        'new_password_confirmation' => 'newpassword123',
    ])->assertOk();

    $this->postJson('/api/login', ['phone' => '777111222', 'password' => 'newpassword123'])
        ->assertOk();
});

test('forgot password stores a hashed code and a queued SMS, generic response', function () {
    $user = User::factory()->branchManager()->create(['phone' => '777333444']);

    $known = $this->postJson('/api/auth/forgot-password', ['phone' => '777333444'])
        ->assertOk()->json('message');
    $unknown = $this->postJson('/api/auth/forgot-password', ['phone' => '777999000'])
        ->assertOk()->json('message');

    expect($known)->toBe($unknown);

    $sms = SmsMessage::query()->where('purpose', 'password_reset')->firstOrFail();
    expect($sms->recipient_phone)->toBe('777333444')
        ->and($sms->status)->toBe('queued')
        ->and($sms->user_id)->toBe($user->id);

    preg_match('/(\d{6})/', $sms->body, $m);
    $record = PasswordResetCode::query()->firstOrFail();
    expect($record->code_hash)->not->toBe($m[1])
        ->and(Hash::check($m[1], $record->code_hash))->toBeTrue()
        ->and($record->expires_at->isFuture())->toBeTrue();
});

test('reset password works once and rejects wrong or expired codes', function () {
    $user = User::factory()->employee()->create(['phone' => '777555666']);
    $this->postJson('/api/auth/forgot-password', ['phone' => '777555666'])->assertOk();
    preg_match('/(\d{6})/', SmsMessage::query()->firstOrFail()->body, $m);
    $code = $m[1];

    $this->postJson('/api/auth/reset-password', [
        'phone' => '777555666', 'code' => '000000',
        'new_password' => 'resetpassword1', 'new_password_confirmation' => 'resetpassword1',
    ])->assertUnprocessable();

    $this->postJson('/api/auth/reset-password', [
        'phone' => '777555666', 'code' => $code,
        'new_password' => 'resetpassword1', 'new_password_confirmation' => 'resetpassword1',
    ])->assertOk();

    // Code is single-use.
    $this->postJson('/api/auth/reset-password', [
        'phone' => '777555666', 'code' => $code,
        'new_password' => 'anotherpass123', 'new_password_confirmation' => 'anotherpass123',
    ])->assertUnprocessable();

    $this->postJson('/api/login', ['phone' => '777555666', 'password' => 'resetpassword1'])
        ->assertOk();

    // Expired code rejected.
    $this->travel(61)->seconds();
    $this->postJson('/api/auth/forgot-password', ['phone' => '777555666'])->assertOk();
    preg_match('/(\d{6})/', SmsMessage::query()->latest()->firstOrFail()->body, $m2);
    PasswordResetCode::query()->whereNull('used_at')
        ->update(['expires_at' => now()->subMinute()]);
    $this->postJson('/api/auth/reset-password', [
        'phone' => '777555666', 'code' => $m2[1],
        'new_password' => 'expiredpass123', 'new_password_confirmation' => 'expiredpass123',
    ])->assertUnprocessable();
});
