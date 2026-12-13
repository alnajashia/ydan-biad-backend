<?php

namespace App\Features\Fleet\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'code',
    'name_ar',
    'name_en',
])]
class VehicleType extends Model {}
