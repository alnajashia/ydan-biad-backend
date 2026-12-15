<?php

namespace App\Features\Users\Application\Services;

use App\Features\Customers\Infrastructure\Persistence\Models\CustomerNotification;
use App\Features\Customers\Infrastructure\Persistence\Models\SmsMessage;
use App\Features\Users\Application\DTOs\CreateUserDTO;
use App\Features\Users\Application\DTOs\UpdateUserDTO;
use App\Features\Users\Application\UseCases\CreateUserUseCase;
use App\Features\Users\Application\UseCases\DeleteUserUseCase;
use App\Features\Users\Application\UseCases\GetUserUseCase;
use App\Features\Users\Application\UseCases\ListUsersUseCase;
use App\Features\Users\Application\UseCases\UpdateUserUseCase;
use App\Features\Users\Domain\Entities\UserEntity;
use App\Features\Users\Domain\Enums\UserStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserService
{
    public function __construct(
        private readonly ListUsersUseCase $listUsers,
        private readonly GetUserUseCase $getUser,
        private readonly CreateUserUseCase $createUser,
        private readonly UpdateUserUseCase $updateUser,
        private readonly DeleteUserUseCase $deleteUser,
    ) {}

    /**
     * @return LengthAwarePaginator<int, UserEntity>
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->listUsers->execute($perPage);
    }

    public function find(int $id): ?UserEntity
    {
        return $this->getUser->execute($id);
    }

    public function create(CreateUserDTO $dto): UserEntity
    {
        return $this->createUser->execute($dto);
    }

    public function update(int $userId, UpdateUserDTO $dto): UserEntity
    {
        return $this->updateUser->execute($userId, $dto);
    }

    public function delete(int $userId): bool
    {
        return $this->deleteUser->execute($userId);
    }

    /**
     * Activate a suspended account so it can log in again. The user
     * is told his account was confirmed: an in-app notification plus
     * an SMS outbox row (stored only — sending is a later step).
     * Re-activating an already active account notifies nobody.
     */
    public function activate(int $userId): UserEntity
    {
        $before = $this->getUser->execute($userId);
        $activated = $this->updateUser->execute($userId, new UpdateUserDTO(status: UserStatus::Active));

        if ($before !== null && ! $before->isActive()) {
            $body = 'تم تأكيد حسابك في «يد بيد». يمكنك الآن تسجيل الدخول واستخدام التطبيق.';

            CustomerNotification::create([
                'user_id' => $activated->id,
                'shipment_id' => null,
                'title' => 'تم تأكيد حسابك',
                'body' => $body,
                'recipient_phone' => $activated->phone->value,
            ]);

            SmsMessage::create([
                'recipient_phone' => $activated->phone->value,
                'body' => $body,
                'purpose' => 'account_activated',
                'shipment_id' => null,
                'user_id' => $activated->id,
                'status' => 'queued',
            ]);
        }

        return $activated;
    }

    /**
     * Suspend an account: it can no longer log in or use the API.
     */
    public function suspend(int $userId): UserEntity
    {
        return $this->updateUser->execute($userId, new UpdateUserDTO(status: UserStatus::Suspended));
    }
}
