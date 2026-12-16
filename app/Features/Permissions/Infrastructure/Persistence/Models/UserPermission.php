<?php

namespace App\Features\Permissions\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

class UserPermission extends Model
{
    protected $fillable = ['user_id', 'permission_code', 'granted'];

    protected function casts(): array
    {
        return ['granted' => 'boolean'];
    }
}
