<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // The per-kg rate is now mandatory. Legacy rows created while it was
        // optional may hold a NULL rate; backfill them with the service
        // default so no route is left without a rate.
        DB::table('shipping_prices')
            ->whereNull('price_per_kg')
            ->update(['price_per_kg' => 500]);

        Schema::table('shipping_prices', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipping_prices', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->after('destination_city_id');
        });
    }
};
