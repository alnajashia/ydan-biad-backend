<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Courier task assignment (Phase 5): a shipment can be assigned to one
     * courier for pickup from the sender and to (usually another) courier
     * for final delivery to the recipient. Deleting a courier user releases
     * their assignments (courier ids → null).
     */
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('pickup_courier_id')->nullable()->after('trip_id')->constrained('users')->nullOnDelete();
            $table->foreignId('delivery_courier_id')->nullable()->after('pickup_courier_id')->constrained('users')->nullOnDelete();
            $table->timestamp('pickup_assigned_at')->nullable()->after('delivery_courier_id');
            $table->timestamp('delivery_assigned_at')->nullable()->after('pickup_assigned_at');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pickup_courier_id');
            $table->dropConstrainedForeignId('delivery_courier_id');
            $table->dropColumn(['pickup_assigned_at', 'delivery_assigned_at']);
        });
    }
};
