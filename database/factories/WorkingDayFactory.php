<?php

namespace Database\Factories;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\WorkingDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkingDay>
 */
class WorkingDayFactory extends Factory
{
    protected $model = WorkingDay::class;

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
            'weekday' => fake()->numberBetween(0, 6),
            'is_open' => true,
            'open_time' => '08:00:00',
            'close_time' => '16:00:00',
        ];
    }
}
