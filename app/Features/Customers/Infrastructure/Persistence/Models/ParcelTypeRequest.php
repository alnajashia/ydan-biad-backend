<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Audit\Infrastructure\Support\HasAuditColumns;
use App\Features\Customers\Domain\Enums\ParcelTypeRequestStatus;
use Database\Factories\ParcelTypeRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id',
    'requested_name',
    'description',
    'status',
    'created_by',
    'updated_by',
])]
class ParcelTypeRequest extends Model
{
    /** @use HasFactory<ParcelTypeRequestFactory> */
    use HasAuditColumns, HasFactory;

    protected static function newFactory(): ParcelTypeRequestFactory
    {
        return ParcelTypeRequestFactory::new();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ParcelTypeRequestStatus::class,
        ];
    }
}
