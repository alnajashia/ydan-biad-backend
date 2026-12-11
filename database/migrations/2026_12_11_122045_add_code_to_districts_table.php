<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('districts', function (Blueprint $table) {
            $table->string('code', 32)->nullable()->after('name_en');
            // Codes are unique within a governorate, not globally
            // (e.g. `az_zahir` exists in both Al Bayda and Saada),
            // so the uniqueness is scoped to the governorate.
            $table->unique(['city_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('districts', function (Blueprint $table) {
            $table->dropUnique(['city_id', 'code']);
            $table->dropColumn('code');
        });
    }
};
