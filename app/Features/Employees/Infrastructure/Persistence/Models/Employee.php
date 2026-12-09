<?php

namespace App\Features\Employees\Infrastructure\Persistence\Models;

use App\Features\Audit\Infrastructure\Support\HasAuditColumns;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'branch_id',
    'job_id',
    'employee_number',
    'created_by',
    'updated_by',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasAuditColumns, HasFactory;

    protected static function newFactory(): EmployeeFactory
    {
        return EmployeeFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }
}
