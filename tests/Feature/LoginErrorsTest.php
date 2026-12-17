<?php

use App\Features\Users\Domain\Enums\UserStatus;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('wrong phone and wrong password get the same generic Arabic message', function () {
    User::factory()->create(['phone' => '777123456']);

    $wrongPassword = $this->postJson('/api/login', [
        'phone' => '777123456',
        'password' => 'wrong-password',
    ])->assertUnprocessable();

    $wrongPhone = $this->postJson('/api/login', [
        'phone' => '777999999',
        'password' => 'password',
    ])->assertUnprocessable();

    $wrongPassword->assertJsonPath('errors.phone.0', 'رقم الهاتف أو كلمة المرور غير صحيحة.');
    $wrongPhone->assertJsonPath('errors.phone.0', 'رقم الهاتف أو كلمة المرور غير صحيحة.');
});

test('suspended account with correct credentials is told it is suspended', function () {
    User::factory()->suspended()->create(['phone' => '777123456']);

    $this->postJson('/api/login', [
        'phone' => '777123456',
        'password' => 'password',
    ])->assertUnprocessable()
        ->assertJsonPath('errors.phone.0', 'حسابك موقوف. تواصل مع الإدارة.');
});

test('inactive account with correct credentials is told it awaits activation', function () {
    User::factory()->create(['phone' => '777123456', 'status' => UserStatus::Inactive]);

    $this->postJson('/api/login', [
        'phone' => '777123456',
        'password' => 'password',
    ])->assertUnprocessable()
        ->assertJsonPath('errors.phone.0', 'حسابك بانتظار تأكيد مدير النظام. سنعلمك برسالة عند تأكيده، ثم يمكنك تسجيل الدخول.');
});

test('suspended account with wrong password still gets the generic message', function () {
    User::factory()->suspended()->create(['phone' => '777123456']);

    $this->postJson('/api/login', [
        'phone' => '777123456',
        'password' => 'wrong-password',
    ])->assertUnprocessable()
        ->assertJsonPath('errors.phone.0', 'رقم الهاتف أو كلمة المرور غير صحيحة.');
});

test('english is used only when Accept-Language asks for it', function () {
    User::factory()->create(['phone' => '777123456']);

    $this->withHeader('Accept-Language', 'en')->postJson('/api/login', [
        'phone' => '777123456',
        'password' => 'wrong-password',
    ])->assertUnprocessable()
        ->assertJsonPath('errors.phone.0', 'The phone number or password is incorrect.');
});

test('suspending a user mid-session rejects his token with account_suspended code', function () {
    $user = User::factory()->create(['phone' => '777123456']);
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/me')->assertOk();

    $user->update(['status' => UserStatus::Suspended]);
    auth()->forgetGuards(); // next real request re-reads the user

    $this->withToken($token)->getJson('/api/me')
        ->assertForbidden()
        ->assertJsonPath('code', 'account_suspended')
        ->assertJsonPath('message', 'حسابك موقوف. تواصل مع الإدارة.');
});
