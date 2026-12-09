<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipping_prices', function (Blueprint $table) {
            $table->decimal('price_per_kg', 10, 2)->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('shipping_prices', function (Blueprint $table) {
            $table->dropColumn('price_per_kg');
        });
    }
};
