<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Users\Infrastructure\Persistence\Models\User;
use Database\Factories\SmsMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SMS outbox (standing rule): rows are stored only — no code anywhere
 * in the system sends them; sending is a separate, later step.
 */
#[Fillable([
    'recipient_phone',
    'body',
    'purpose',
    'shipment_id',
    'user_id',
    'status',
])]
class SmsMessage extends Model
{
    /** @use HasFactory<SmsMessageFactory> */
    use HasFactory;

    protected static function newFactory(): SmsMessageFactory
    {
        return SmsMessageFactory::new();
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
