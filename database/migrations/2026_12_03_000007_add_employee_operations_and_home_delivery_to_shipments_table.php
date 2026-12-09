<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 6 — employee branch operations & home delivery:
     *
     *  - created_by_employee_id: set when a branch employee creates the
     *    shipment on behalf of a walk-in customer (null for app-created ones).
     *  - delivery_address: JSON snapshot of the home-delivery address chosen
     *    by the customer (saved address or free-form), frozen at request time.
     *  - delivery_fee: the receiver branch's delivery_price recorded when
     *    home delivery is requested (already part of the priced total).
     *  - home_delivery_requested_at: when the request was made; cancelling
     *    the request clears all three delivery fields again.
     */
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('created_by_employee_id')
                ->nullable()
                ->constrained('employees')
                ->nullOnDelete();
            $table->json('delivery_address')->nullable();
            $table->decimal('delivery_fee', 10, 2)->nullable();
            $table->timestamp('home_delivery_requested_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by_employee_id');
            $table->dropColumn([
                'delivery_address',
                'delivery_fee',
                'home_delivery_requested_at',
            ]);
        });
    }
};
