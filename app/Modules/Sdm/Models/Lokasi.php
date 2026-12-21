<?php

namespace App\Modules\Sdm\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lokasi extends Model
{
    protected $table = 'sdm_lokasi';

    protected $fillable = ['nama', 'alamat', 'unit_kerja_id', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }
}
