<?php

namespace App\Features\Users\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class PhoneNumber
{
    private function __construct(
        public string $value,
    ) {}

    /**
     * Normalize a raw phone number to the 9-digit local form.
     *
     * Accepts the local form (777123456), the national form (0777123456)
     * and the international form (+967777123456 or 967777123456).
     */
    public static function normalize(string $value): string
    {
        // Arabic-Indic (٠-٩) and Eastern Arabic (۰-۹) digits typed on
        // an Arabic keyboard must normalize like Latin digits.
        $value = strtr(trim($value), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        $value = preg_replace('/[\s\-]/', '', $value) ?? '';
        $value = ltrim($value, '+');

        if (str_starts_with($value, '00967')) {
            $value = substr($value, 5);
        }

        if (str_starts_with($value, '967')) {
            $value = substr($value, 3);
        }

        return ltrim($value, '0');
    }

    public static function tryFromString(string $value): ?self
    {
        $normalized = self::normalize($value);

        if (! preg_match('/^7\d{8}$/', $normalized)) {
            return null;
        }

        return new self($normalized);
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function fromString(string $value): self
    {
        $phone = self::tryFromString($value);

        if ($phone === null) {
            throw new InvalidArgumentException('The phone number must be 9 digits starting with 7.');
        }

        return $phone;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
