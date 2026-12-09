<?php

namespace App\Features\Trips\Domain\ValueObjects;

/**
 * The trip OTP: ONE code per trip, generated when the trip departs.
 * The driver shows the same code at the source-branch handover and at
 * the destination-branch receipt — it is never regenerated.
 */
final readonly class TripOtp
{
    public function __construct(
        public string $value,
    ) {}

    public static function generate(): self
    {
        return new self(str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT));
    }
}
