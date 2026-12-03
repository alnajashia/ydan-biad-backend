<?php

namespace Database\Factories;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Employees\Domain\Enums\EmployeeJobTitle;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Employee>
     */
    protected $model = Employee::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->employee(),
            'branch_id' => function (): int {
                $city = City::query()->firstOrCreate(
                    ['name_ar' => 'صنعاء'],
                    ['name_en' => 'Sanaa'],
                );

                return Branch::query()->firstOrCreate(
                    ['name' => 'فرع صنعاء الرئيسي'],
                    [
                        'status' => 'active',
                        'delivery_price' => 0,
                        'city_id' => $city->id,
                    ],
                )->id;
            },
            'job_title' => fake()->randomElement(EmployeeJobTitle::cases()),
            'employee_number' => fake()->unique()->numerify('EMP-#####'),
        ];
    }
}
