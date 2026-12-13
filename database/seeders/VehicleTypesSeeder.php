<?php

namespace Database\Seeders;

use App\Features\Fleet\Infrastructure\Persistence\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleTypesSeeder extends Seeder
{
    /**
     * Ahmed's vehicle types. The admin adds more from the console;
     * this seeder only guarantees the base three exist.
     */
    public function run(): void
    {
        foreach ([
            ['code' => 'truck', 'name_ar' => 'شاحنة', 'name_en' => 'Truck'],
            ['code' => 'hilux', 'name_ar' => 'هيلوكس', 'name_en' => 'Hilux'],
            ['code' => 'motorcycle', 'name_ar' => 'دراجة نارية', 'name_en' => 'Motorcycle'],
        ] as $type) {
            VehicleType::query()->updateOrCreate(['code' => $type['code']], $type);
        }
    }
}
