<?php

namespace Database\Seeders;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\District;
use App\Features\Customers\Infrastructure\Persistence\Models\ParcelTypeModel;
use App\Features\Customers\Infrastructure\Persistence\Models\ShippingPrice;
use Illuminate\Database\Seeder;

class CustomerReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $citiesData = [
            'صنعاء' => ['en' => 'Sanaa', 'districts' => ['بني الحارث', 'السبعين', 'معين', 'آزال'], 'branch' => 'فرع صنعاء - حدة', 'lat' => 15.3694, 'lng' => 44.1910],
            'تعز' => ['en' => 'Taiz', 'districts' => ['القاهرة', 'المظفر', 'صالة', 'التعزية'], 'branch' => 'فرع تعز - المدينة', 'lat' => 13.5782, 'lng' => 44.0216],
            'عدن' => ['en' => 'Aden', 'districts' => ['المنصورة', 'الشيخ عثمان', 'خور مكسر', 'كريتر'], 'branch' => 'فرع عدن - المنصورة', 'lat' => 12.7855, 'lng' => 45.0187],
            'الحديدة' => ['en' => 'Al Hudaydah', 'districts' => ['الحوك', 'الميناء', 'الحالي'], 'branch' => 'فرع الحديدة - المدينة', 'lat' => 14.7978, 'lng' => 42.9545],
            'إب' => ['en' => 'Ibb', 'districts' => ['الظهار', 'المشنة', 'جبلة'], 'branch' => 'فرع إب - المدينة', 'lat' => 13.9667, 'lng' => 44.1833],
        ];

        $cityModels = [];
        foreach ($citiesData as $nameAr => $info) {
            $city = City::query()->firstOrCreate(
                ['name_ar' => $nameAr],
                ['name_en' => $info['en']],
            );
            if ($city->delivery_price === null) {
                $city->update(['delivery_price' => 1000]);
            }
            $cityModels[$nameAr] = $city;

            $firstDistrict = null;
            foreach ($info['districts'] as $districtAr) {
                $district = District::query()->firstOrCreate([
                    'city_id' => $city->id,
                    'name_ar' => $districtAr,
                ]);
                $firstDistrict ??= $district;
            }

            Branch::query()->firstOrCreate(
                ['name' => $info['branch']],
                [
                    'status' => 'active',
                    'address_details' => $info['branch'],
                    'latitude' => $info['lat'],
                    'longitude' => $info['lng'],
                    'city_id' => $city->id,
                    'district_id' => $firstDistrict?->id,
                ],
            );
        }

        // Seed inter-city shipping prices (per-kg rate only)
        foreach ($cityModels as $srcName => $srcCity) {
            foreach ($cityModels as $dstName => $dstCity) {
                ShippingPrice::query()->firstOrCreate(
                    ['source_city_id' => $srcCity->id, 'destination_city_id' => $dstCity->id],
                    ['price_per_kg' => $srcName === $dstName ? 500 : 1000],
                );
            }
        }

        // Seed all parcel types matching Flutter ParcelType enum
        $parcelTypes = [
            ['code' => 'documents', 'name_ar' => 'مستندات', 'name_en' => 'Documents'],
            ['code' => 'parcel', 'name_ar' => 'طرد', 'name_en' => 'Parcel'],
            ['code' => 'electronics', 'name_ar' => 'إلكترونيات', 'name_en' => 'Electronics'],
            ['code' => 'clothes', 'name_ar' => 'ملابس', 'name_en' => 'Clothes'],
            ['code' => 'food', 'name_ar' => 'مواد غذائية', 'name_en' => 'Food'],
            ['code' => 'medicine', 'name_ar' => 'أدوية', 'name_en' => 'Medicine'],
            ['code' => 'books', 'name_ar' => 'كتب', 'name_en' => 'Books'],
            ['code' => 'cosmetics', 'name_ar' => 'مستحضرات تجميل', 'name_en' => 'Cosmetics'],
            ['code' => 'toys', 'name_ar' => 'ألعاب', 'name_en' => 'Toys'],
            ['code' => 'furniture', 'name_ar' => 'أثاث', 'name_en' => 'Furniture'],
            ['code' => 'other', 'name_ar' => 'أخرى', 'name_en' => 'Other'],
        ];

        foreach ($parcelTypes as $type) {
            ParcelTypeModel::query()->firstOrCreate(['code' => $type['code']], $type);
        }
    }
}
