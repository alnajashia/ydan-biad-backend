<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adopt Ahmed's shipment-status model (2026-12-13): seven journey
 * states plus four exception states, replacing the confusing old
 * set. Existing shipments and their tracking history are mapped
 * value by value; `previous_status` remembers where an on-hold
 * shipment resumes to.
 */
return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private array $map = [
        'pending' => 'awaiting_pickup',
        'with_pickup_courier' => 'to_source_branch',
        'at_branch' => 'at_source_branch',
        'in_warehouse' => 'at_source_branch',
        'arrived_at_destination_branch' => 'at_destination_branch',
        'awaiting_delivery' => 'at_destination_branch',
        'rejected' => 'cancelled',
    ];

    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('previous_status')->nullable()->after('status');
            $table->string('status')->default('awaiting_pickup')->change();
        });

        foreach ($this->map as $old => $new) {
            DB::table('shipments')->where('status', $old)->update(['status' => $new]);
            DB::table('shipment_tracking_events')->where('status', $old)->update(['status' => $new]);
        }
    }

    public function down(): void
    {
        $reverse = [
            'awaiting_pickup' => 'pending',
            'to_source_branch' => 'with_pickup_courier',
            'at_source_branch' => 'at_branch',
            'at_destination_branch' => 'arrived_at_destination_branch',
            'delivery_failed' => 'out_for_delivery',
            'on_hold' => 'pending',
            'returned' => 'cancelled',
        ];

        foreach ($reverse as $new => $old) {
            DB::table('shipments')->where('status', $new)->update(['status' => $old]);
            DB::table('shipment_tracking_events')->where('status', $new)->update(['status' => $old]);
        }

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn('previous_status');
            $table->string('status')->default('pending')->change();
        });
    }
};
