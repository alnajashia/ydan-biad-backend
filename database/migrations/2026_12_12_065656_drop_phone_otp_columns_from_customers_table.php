<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop the phone-OTP columns from customers.
     *
     * The OTP lives in the shared phone_verifications table (keyed by
     * phone — the same table the pre-registration flow uses). A customer
     * row cannot hold a code before the customer exists, so these
     * columns were never written by the registration flow and are
     * redundant for the logged-in re-verification flow too.
     * phone_verified_at stays: it records when the phone was verified.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn([
                'phone_verification_code',
                'verification_code_sent_at',
                'verification_code_expires_at',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('phone_verification_code')->nullable();
            $table->timestamp('verification_code_sent_at')->nullable();
            $table->timestamp('verification_code_expires_at')->nullable();
        });
    }
};
