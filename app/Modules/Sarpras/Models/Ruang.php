<?php

namespace App\Modules\Sarpras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ruang extends Model
{
    protected $table = 'sarpras_ruang';

    protected $fillable = [
        'kode', 'nama', 'kawasan_id', 'kapasitas', 'kondisi', 'penanggung_jawab', 'keterangan', 'is_active',
    ];

    protected $casts = [
        'kapasitas' => 'integer',
        'is_active' => 'boolean',
    ];

    public function kawasan(): BelongsTo
    {
        return $this->belongsTo(Kawasan::class, 'kawasan_id');
    }
}
