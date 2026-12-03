<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name_ar', 'name_en'])]
class ParcelTypeModel extends Model
{
    protected $table = 'parcel_types';
}
