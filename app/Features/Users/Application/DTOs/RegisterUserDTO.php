<?php

namespace App\Features\Users\Application\DTOs;

use App\Features\Users\Domain\Enums\Gender;
use App\Features\Users\Domain\Enums\IdentityType;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Domain\Enums\UserStatus;
use App\Features\Users\Domain\ValueObjects\PhoneNumber;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;

final readonly class RegisterUserDTO
{
    public function __construct(
        public string $fullName,
        public PhoneNumber $phone,
        public string $password,
        public Gender $gender,
        public IdentityType $identityType,
        public string $identityNumber,
        public UploadedFile|string $identityFrontImage,
        public UploadedFile|string $identityBackImage,
        public DateTimeImmutable $identityExpiryDate,
        public ?string $city = null,
        public ?string $district = null,
        public ?string $currentAddress = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            fullName: $data['full_name'],
            phone: PhoneNumber::fromString($data['phone']),
            password: $data['password'],
            gender: Gender::from($data['gender']),
            identityType: IdentityType::from($data['identity_type']),
            identityNumber: $data['identity_number'],
            identityFrontImage: $data['identity_front_image'],
            identityBackImage: $data['identity_back_image'],
            identityExpiryDate: new DateTimeImmutable($data['identity_expiry_date']),
            city: $data['city'] ?? null,
            district: $data['district'] ?? null,
            currentAddress: $data['current_address'] ?? null,
            latitude: isset($data['latitude']) ? (float) $data['latitude'] : null,
            longitude: isset($data['longitude']) ? (float) $data['longitude'] : null,
        );
    }

    public function withStoredImages(string $frontImage, string $backImage): self
    {
        return new self(
            fullName: $this->fullName,
            phone: $this->phone,
            password: $this->password,
            gender: $this->gender,
            identityType: $this->identityType,
            identityNumber: $this->identityNumber,
            identityFrontImage: $frontImage,
            identityBackImage: $backImage,
            identityExpiryDate: $this->identityExpiryDate,
            city: $this->city,
            district: $this->district,
            currentAddress: $this->currentAddress,
            latitude: $this->latitude,
            longitude: $this->longitude,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return [
            'full_name' => $this->fullName,
            'phone' => $this->phone->value,
            'password' => $this->password,
            'gender' => $this->gender->value,
            'status' => UserStatus::Suspended->value,
            'identity_type' => $this->identityType->value,
            'identity_number' => $this->identityNumber,
            'identity_front_image' => $this->identityFrontImage,
            'identity_back_image' => $this->identityBackImage,
            'identity_expiry_date' => $this->identityExpiryDate->format('Y-m-d'),
            'role' => UserRole::Customer->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toCustomerPersistenceArray(int $userId): array
    {
        return array_filter([
            'user_id' => $userId,
            'city' => $this->city,
            'district' => $this->district,
            'current_address' => $this->currentAddress,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
