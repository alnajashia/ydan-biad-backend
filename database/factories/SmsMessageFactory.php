<?php

namespace Database\Factories;

use App\Features\Customers\Infrastructure\Persistence\Models\SmsMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsMessage>
 */
class SmsMessageFactory extends Factory
{
    protected $model = SmsMessage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recipient_phone' => fake()->numerify('7########'),
            'body' => fake()->sentence(),
            'purpose' => 'arrival',
            'shipment_id' => null,
            'user_id' => null,
            'status' => 'queued',
        ];
    }
}
