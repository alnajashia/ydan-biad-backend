<?php

namespace App\Features\Users\Application\UseCases;

use App\Features\Customers\Domain\Repositories\CustomerRepositoryInterface;
use App\Features\Users\Application\DTOs\RegisterUserDTO;
use App\Features\Users\Domain\Entities\UserEntity;
use App\Features\Users\Domain\Repositories\UserRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class RegisterUserUseCase
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly CustomerRepositoryInterface $customers,
    ) {}

    /**
     * Register a new customer user and create their linked customer profile.
     * The account starts suspended until an admin activates it.
     */
    public function execute(RegisterUserDTO $dto): UserEntity
    {
        $dto = $dto->withStoredImages(
            $this->storeImage($dto->identityFrontImage),
            $this->storeImage($dto->identityBackImage),
        );

        return DB::transaction(function () use ($dto): UserEntity {
            $user = $this->users->create($dto->toPersistenceArray());
            $this->customers->create($dto->toCustomerPersistenceArray($user->id));

            return $this->users->findById($user->id) ?? $user;
        });
    }

    private function storeImage(UploadedFile|string $image): string
    {
        if ($image instanceof UploadedFile) {
            return $image->store('identity', 'public');
        }

        return $image;
    }
}
