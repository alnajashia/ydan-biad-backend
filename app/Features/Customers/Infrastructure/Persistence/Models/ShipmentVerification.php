<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Customers\Domain\Enums\VerificationType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'shipment_id',
    'verification_type',
    'code',
    'recipient_phone',
    'recipient_type',
    'expires_at',
    'verified_at',
])]
class ShipmentVerification extends Model
{
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verification_type' => VerificationType::class,
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
}
