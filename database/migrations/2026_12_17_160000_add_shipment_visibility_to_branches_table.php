<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table): void {
            // all | own | warehouse | district — see ShipmentVisibility.
            // Default 'own' keeps every existing branch on the previous
            // sender-or-receiver scoping until the admin changes it.
            $table->string('shipment_visibility')->default('own');
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table): void {
            $table->dropColumn('shipment_visibility');
        });
    }
};
