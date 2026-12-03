<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number')->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('status')->default('pending')->index();

            // Recipient details (Wizard Step 1)
            $table->string('recipient_name');
            $table->string('recipient_phone', 32)->index();
            $table->string('recipient_alt_phone', 32)->nullable();
            $table->foreignId('sender_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('receiver_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('pickup_branch_name')->nullable();

            // Pickup details (Wizard Step 3)
            $table->string('pickup_method')->default('another_address');
            $table->string('pickup_person')->nullable();
            $table->text('pickup_address')->nullable();
            $table->string('pickup_area_name')->nullable();
            $table->decimal('pickup_latitude', 10, 7)->nullable();
            $table->decimal('pickup_longitude', 10, 7)->nullable();
            $table->text('notes')->nullable();

            // Pricing & totals
            $table->foreignId('price_id')->nullable()->constrained('shipping_prices')->nullOnDelete();
            $table->unsignedBigInteger('trip_id')->nullable()->index();
            $table->decimal('total_weight', 10, 2)->default(0);
            $table->decimal('total_price', 10, 2)->default(0);
            $table->boolean('is_favorite')->default(false);
            $table->timestamp('expected_delivery_at')->nullable();
            $table->timestamps();
        });

        Schema::create('parcels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('parcel_type_id')->nullable()->constrained('parcel_types')->nullOnDelete();
            $table->string('type_code')->default('documents');
            $table->text('description')->nullable();
            $table->unsignedInteger('item_count')->default(1);
            $table->decimal('weight', 10, 2)->default(0);
            $table->boolean('is_fragile')->default(false);
            $table->boolean('has_chemicals')->default(false);
            $table->unsignedTinyInteger('sensitivity_level')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shipment_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('schedule_type')->default('pickup');
            $table->date('scheduled_date');
            $table->string('time_slot')->default('afternoon');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('shipment_tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('status');
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['shipment_id', 'occurred_at']);
        });

        Schema::create('shipment_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('verification_type'); // pickup_from_customer | branch_handover | delivery_to_recipient
            $table->string('code', 64)->unique();
            $table->string('recipient_phone', 32);
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->nullOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('recipient_phone', 32)->nullable();
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_notifications');
        Schema::dropIfExists('shipment_verifications');
        Schema::dropIfExists('shipment_tracking_events');
        Schema::dropIfExists('shipment_schedules');
        Schema::dropIfExists('parcels');
        Schema::dropIfExists('shipments');
    }
};
