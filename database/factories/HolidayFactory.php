<?php

namespace Database\Factories;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\Holiday;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Holiday>
 */
class HolidayFactory extends Factory
{
    protected $model = Holiday::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => fn (): int => Branch::query()->create([
                'name' => 'فرع '.fake()->unique()->numerify('####'),
                'status' => 'active',
                'city_id' => City::query()->create([
                    'name_ar' => 'مدينة '.fake()->unique()->numerify('####'),
                    'name_en' => 'City '.fake()->unique()->numerify('####'),
                ])->id,
            ])->id,
            'date' => fake()->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d'),
            'name' => fake()->words(2, true),
        ];
    }
}
