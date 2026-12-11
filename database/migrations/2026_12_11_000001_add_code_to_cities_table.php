<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            // Stable machine-readable identifier (snake_case, no spaces),
            // used by `if` checks in the apps, e.g. `city.code === 'al_hudaydah'`.
            // Nullable so cities created before this column keep working.
            $table->string('code', 32)->nullable()->unique()->after('name_en');
        });
    }

    public function down(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            $table->dropColumn('code');
        });
    }
};
