<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One saved address per customer (Ahmed, 2026-12-18).
     *
     * Existing duplicates are removed first, keeping for each customer
     * the most recently updated address (highest id breaks a tie), so
     * the unique index below can be created on data that already has
     * duplicates. The dedupe is plain query-builder work — no
     * vendor-specific SQL — so it runs the same on MySQL, PostgreSQL
     * and SQLite. No table references customer_addresses.id, so
     * deleting the older duplicates cannot break a foreign key;
     * shipments keep their own frozen address snapshots.
     *
     * The single remaining address is the customer's address, so it is
     * marked is_default. POST /customer/addresses now upserts this row
     * instead of creating a second one (see CustomerAddressService).
     */
    public function up(): void
    {
        $duplicateCustomerIds = DB::table('customer_addresses')
            ->select('customer_id')
            ->groupBy('customer_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('customer_id');

        foreach ($duplicateCustomerIds as $customerId) {
            $keepId = DB::table('customer_addresses')
                ->where('customer_id', $customerId)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->value('id');

            DB::table('customer_addresses')
                ->where('customer_id', $customerId)
                ->where('id', '!=', $keepId)
                ->delete();
        }

        DB::table('customer_addresses')->update(['is_default' => true]);

        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->unique('customer_id', 'customer_addresses_customer_id_unique');
        });
    }

    /**
     * Only the constraint is reversible: duplicates deleted in up()
     * cannot be restored.
     */
    public function down(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->dropUnique('customer_addresses_customer_id_unique');
        });
    }
};
