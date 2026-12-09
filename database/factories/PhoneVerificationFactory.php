<?php

namespace Database\Factories;

use App\Features\Users\Infrastructure\Persistence\Models\PhoneVerification;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<PhoneVerification>
 */
class PhoneVerificationFactory extends Factory
{
    protected $model = PhoneVerification::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'phone' => fake()->unique()->numerify('7########'),
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(15),
            'last_sent_at' => now(),
            'attempts' => 0,
            'verified_at' => null,
            'verification_token_hash' => null,
            'token_expires_at' => null,
        ];
    }
}
