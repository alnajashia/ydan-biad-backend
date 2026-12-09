<?php

namespace App\Features\Users\Infrastructure\Persistence\Models;

use Database\Factories\PhoneVerificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'phone',
    'code_hash',
    'expires_at',
    'last_sent_at',
    'attempts',
    'verified_at',
    'verification_token_hash',
    'token_expires_at',
])]
class PhoneVerification extends Model
{
    /** @use HasFactory<PhoneVerificationFactory> */
    use HasFactory;

    protected static function newFactory(): PhoneVerificationFactory
    {
        return PhoneVerificationFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'verified_at' => 'datetime',
            'token_expires_at' => 'datetime',
        ];
    }

    public function isCodeExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    public function isTokenUsable(): bool
    {
        return $this->verified_at !== null
            && $this->verification_token_hash !== null
            && $this->token_expires_at !== null
            && $this->token_expires_at->isFuture();
    }
}
