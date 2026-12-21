<?php

namespace App\Modules\Sdm\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jabatan extends Model
{
    protected $table = 'sdm_jabatan';

    protected $fillable = ['nama', 'unit_kerja_id', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }
}
