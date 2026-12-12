<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saved addresses identify their city/district by foreign keys only.
     *
     * The free-text `address_line` stays exactly as it is — it is the
     * street address, not a place name. The stored `city` / `district`
     * strings are replaced by `city_id` / `district_id`, resolved from
     * the cities/districts tables when displayed, so a stored name can
     * never go stale or mismatch the reference data (same rule already
     * applied to the customers table).
     *
     * Existing rows are backfilled by matching the stored Arabic names
     * (`cities.name_ar`, then `districts.name_ar` inside that city).
     * A row whose name matches nothing keeps a NULL `city_id` — the
     * column stays nullable at DB level and `city_id` is enforced as
     * required by request validation for new and updated addresses.
     */
    public function up(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->foreignId('city_id')->nullable()->after('label')->constrained('cities');
            $table->foreignId('district_id')->nullable()->after('city_id')->constrained('districts');
        });

        DB::table('customer_addresses')->orderBy('id')->chunkById(100, function ($addresses) {
            foreach ($addresses as $address) {
                $city = DB::table('cities')->where('name_ar', $address->city)->first();

                if ($city === null) {
                    continue;
                }

                $districtId = null;

                if ($address->district !== null && $address->district !== '') {
                    $district = DB::table('districts')
                        ->where('city_id', $city->id)
                        ->where('name_ar', $address->district)
                        ->first();
                    $districtId = $district?->id;
                }

                DB::table('customer_addresses')->where('id', $address->id)->update([
                    'city_id' => $city->id,
                    'district_id' => $districtId,
                ]);
            }
        });

        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->dropColumn(['city', 'district']);
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->string('city')->nullable()->after('label');
            $table->string('district')->nullable()->after('city');
        });

        DB::table('customer_addresses')->orderBy('id')->chunkById(100, function ($addresses) {
            foreach ($addresses as $address) {
                $city = $address->city_id !== null
                    ? DB::table('cities')->where('id', $address->city_id)->first()
                    : null;
                $district = $address->district_id !== null
                    ? DB::table('districts')->where('id', $address->district_id)->first()
                    : null;

                DB::table('customer_addresses')->where('id', $address->id)->update([
                    'city' => $city?->name_ar,
                    'district' => $district?->name_ar,
                ]);
            }
        });

        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('city_id');
            $table->dropConstrainedForeignId('district_id');
        });
    }
};
