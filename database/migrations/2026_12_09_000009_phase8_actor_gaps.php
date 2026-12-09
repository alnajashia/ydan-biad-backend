<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Trip OTP: one code per trip, generated at depart, verified twice
        // (source handover to the driver, destination receipt).
        Schema::table('trips', function (Blueprint $table): void {
            $table->string('otp_code', 16)->nullable()->after('status');
            $table->timestamp('otp_handed_over_at')->nullable()->after('otp_code');
            $table->timestamp('otp_received_at')->nullable()->after('otp_handed_over_at');
        });

        // Warehouse transfer state (owner's words: لم يحول / تم التحويل),
        // independent of ShipmentStatus (at_branch / in_warehouse).
        Schema::table('shipments', function (Blueprint $table): void {
            $table->string('warehouse_state')->default('not_transferred')->after('status');
        });

        // Phone verification for registration (public flow, before a user
        // exists): code + resend/attempt bookkeeping + verification token.
        Schema::create('phone_verifications', function (Blueprint $table): void {
            $table->id();
            $table->string('phone', 32)->unique();
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->timestamp('last_sent_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_token_hash')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamps();
        });

        // SMS outbox (standing rule: rows are stored only — no sending
        // code is ever written for them; sending is a later step).
        Schema::create('sms_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('recipient_phone', 32);
            $table->text('body');
            $table->string('purpose', 64);
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('queued');
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        // Parcel-type requests from customers (admin approves/rejects).
        Schema::create('parcel_type_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('requested_name');
            $table->text('description')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();

            $table->index('status');
        });

        // Branch holidays (branch_id null = every branch) and working days.
        Schema::create('holidays', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->date('date');
            $table->string('name');
            $table->timestamps();

            $table->unique(['branch_id', 'date']);
            $table->index('date');
        });

        Schema::create('working_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday … 6 = Saturday
            $table->boolean('is_open')->default(true);
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'weekday']);
        });

        // Two-step warehouse transfer: employee initiates, warehouse keeper
        // confirms.
        Schema::create('warehouse_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('initiated_by_employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('confirmed_by_keeper_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('status')->default('pending');
            $table->timestamps();

            $table->index(['shipment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_transfers');
        Schema::dropIfExists('working_days');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('parcel_type_requests');
        Schema::dropIfExists('sms_messages');
        Schema::dropIfExists('phone_verifications');

        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropColumn('warehouse_state');
        });

        Schema::table('trips', function (Blueprint $table): void {
            $table->dropColumn(['otp_code', 'otp_handed_over_at', 'otp_received_at']);
        });
    }
};
