<?php

namespace App\Modules\Sarpras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kawasan extends Model
{
    protected $table = 'sarpras_kawasan';

    protected $fillable = [
        'kode', 'nama', 'foto', 'luas', 'latitude', 'longitude', 'penanggung_jawab', 'keterangan', 'dokumen', 'is_active',
    ];

    protected $casts = [
        'dokumen' => 'array',
        'is_active' => 'boolean',
    ];

    public function ruangs(): HasMany
    {
        return $this->hasMany(Ruang::class, 'kawasan_id');
    }
}
