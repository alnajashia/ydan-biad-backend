<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Audit\Infrastructure\Support\HasAuditColumns;
use App\Features\Customers\Domain\Enums\WarehouseTransferStatus;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use Database\Factories\WarehouseTransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'shipment_id',
    'initiated_by_employee_id',
    'confirmed_by_keeper_id',
    'status',
    'created_by',
    'updated_by',
])]
class WarehouseTransfer extends Model
{
    /** @use HasFactory<WarehouseTransferFactory> */
    use HasAuditColumns, HasFactory;

    protected static function newFactory(): WarehouseTransferFactory
    {
        return WarehouseTransferFactory::new();
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'initiated_by_employee_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'confirmed_by_keeper_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WarehouseTransferStatus::class,
        ];
    }
}
