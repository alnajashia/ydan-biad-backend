<?php

namespace Database\Factories;

use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use App\Features\Customers\Infrastructure\Persistence\Models\ParcelTypeRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParcelTypeRequest>
 */
class ParcelTypeRequestFactory extends Factory
{
    protected $model = ParcelTypeRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'requested_name' => fake()->unique()->words(2, true),
            'description' => null,
            'status' => 'pending',
        ];
    }
}
