<?php

namespace App\Modules\Sdm\Models;

use Illuminate\Database\Eloquent\Model;

class UnitKerja extends Model
{
    protected $table = 'sdm_unit_kerja';

    protected $fillable = ['kode', 'nama', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
