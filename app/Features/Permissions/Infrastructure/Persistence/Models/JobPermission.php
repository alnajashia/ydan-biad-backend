<?php

namespace App\Features\Permissions\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

class JobPermission extends Model
{
    protected $fillable = ['job_id', 'permission_code', 'granted'];

    protected function casts(): array
    {
        return ['granted' => 'boolean'];
    }
}
