<?php

namespace App\Features\Users\Application\UseCases;

use App\Features\Audit\Application\Services\ActivityLogger;
use App\Features\Users\Application\Services\TokenService;
use App\Features\Users\Infrastructure\Persistence\Models\User;

class LogoutUserUseCase
{
    public function __construct(
        private readonly TokenService $tokens,
        private readonly ActivityLogger $activity,
    ) {}

    public function execute(?int $accessTokenId, ?User $actor = null): void
    {
        $this->tokens->revokeCurrentSession($accessTokenId);

        $this->activity->log($actor, 'auth.logout', $actor);
    }
}
