<?php

namespace Database\Factories;

use App\Features\Fleet\Domain\Enums\VehicleStatus;
use App\Features\Fleet\Domain\Enums\VehicleType;
use App\Features\Fleet\Infrastructure\Persistence\Models\Vehicle;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Vehicle>
     */
    protected $model = Vehicle::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->driver(),
            'type' => fake()->randomElement(VehicleType::cases()),
            'model' => fake()->randomElement([
                'Toyota Hilux',
                'Toyota Hiace',
                'Nissan Patrol Pickup',
                'Isuzu D-Max',
                'Mitsubishi Canter',
                'Hyundai Porter',
            ]),
            'plate_number' => fake()->unique()->numerify('######'),
            'status' => VehicleStatus::Active,
            'max_load_kg' => fake()->randomFloat(2, 200, 5000),
        ];
    }
}
