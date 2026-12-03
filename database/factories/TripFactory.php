<?php

namespace Database\Factories;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Trips\Domain\Enums\TripStatus;
use App\Features\Trips\Infrastructure\Persistence\Models\Trip;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Trip>
     */
    protected $model = Trip::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_number' => 'TRP-'.fake()->unique()->numerify('######'),
            'source_branch_id' => fn (): int => $this->branchId('صنعاء', 'Sanaa', 'فرع صنعاء الرئيسي'),
            'destination_branch_id' => fn (): int => $this->branchId('عدن', 'Aden', 'فرع عدن الرئيسي'),
            'driver_user_id' => User::factory()->driver(),
            'created_by_employee_id' => null,
            'vehicle_id' => null,
            'status' => TripStatus::Scheduled,
            'departed_at' => null,
            'arrived_at' => null,
            'notes' => null,
        ];
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TripStatus::InProgress,
            'departed_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TripStatus::Completed,
            'departed_at' => now()->subHours(5),
            'arrived_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TripStatus::Cancelled,
        ]);
    }

    private function branchId(string $cityAr, string $cityEn, string $branchName): int
    {
        $city = City::query()->firstOrCreate(
            ['name_ar' => $cityAr],
            ['name_en' => $cityEn],
        );

        return Branch::query()->firstOrCreate(
            ['name' => $branchName],
            [
                'status' => 'active',
                'delivery_price' => 0,
                'city_id' => $city->id,
            ],
        )->id;
    }
}
