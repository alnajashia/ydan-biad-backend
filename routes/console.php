<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Prune expired operational security/idempotency records daily so tables never grow unbounded.
Schedule::call(function (): void {
    DB::table('idempotency_keys')->where('expires_at', '<', now())->delete();
    DB::table('password_reset_codes')->where('expires_at', '<', now()->subDay())->delete();
    DB::table('phone_verifications')->where('expires_at', '<', now()->subDays(2))->delete();
})->daily()->name('prune-expired-tokens-and-idempotency');
