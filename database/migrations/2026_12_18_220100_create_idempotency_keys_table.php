<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Server-side double-submit guard (Ahmed, 2026-12-18).
     *
     * One row per claimed creation: (actor, scope, key) is unique, so
     * a repeated submit with the same Idempotency-Key replays the
     * first response instead of creating a second record. See
     * App\Http\Middleware\EnsureIdempotency.
     *
     * actor_key is "user:{id}" for signed-in callers and
     * "guest:{ip-hash}" for registration; it is deliberately not a
     * foreign key so rows survive account deletion until they expire
     * (24 hours).
     * request_hash is an HMAC of the payload, never the payload
     * itself, so passwords in a registration body are not recoverable
     * from this table.
     */
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('actor_key', 100);
            $table->string('scope', 255);
            $table->string('idempotency_key', 255);
            $table->string('request_hash', 64);
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->text('response_body')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique(['actor_key', 'scope', 'idempotency_key'], 'idempotency_keys_actor_scope_key_unique');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
