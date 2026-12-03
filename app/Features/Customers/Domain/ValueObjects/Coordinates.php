<?php

namespace App\Features\Customers\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class Coordinates
{
    private function __construct(
        public float $latitude,
        public float $longitude,
    ) {}

    public static function tryFromFloats(?float $latitude, ?float $longitude): ?self
    {
        if ($latitude === null || $longitude === null) {
            return null;
        }

        if ($latitude < -90.0 || $latitude > 90.0 || $longitude < -180.0 || $longitude > 180.0) {
            return null;
        }

        return new self($latitude, $longitude);
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function fromFloats(float $latitude, float $longitude): self
    {
        $coordinates = self::tryFromFloats($latitude, $longitude);

        if ($coordinates === null) {
            throw new InvalidArgumentException('The latitude must be between -90 and 90 and the longitude between -180 and 180.');
        }

        return $coordinates;
    }

    /**
     * @return array{latitude: float, longitude: float}
     */
    public function toArray(): array
    {
        return [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }

    public function equals(self $other): bool
    {
        return $this->latitude === $other->latitude && $this->longitude === $other->longitude;
    }

    public function __toString(): string
    {
        return $this->latitude.','.$this->longitude;
    }
}
