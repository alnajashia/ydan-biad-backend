<?php

namespace App\Features\Employees\Infrastructure\Persistence\Models;

use App\Features\Audit\Infrastructure\Support\HasAuditColumns;
use Database\Factories\JobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'created_by',
    'updated_by',
])]
class Job extends Model
{
    /** @use HasFactory<JobFactory> */
    use HasAuditColumns, HasFactory;

    protected static function newFactory(): JobFactory
    {
        return JobFactory::new();
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
