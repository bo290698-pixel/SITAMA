<?php

namespace App\Modules\Sarpras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kawasan extends Model
{
    protected $table = 'sarpras_kawasan';

    protected $fillable = [
        'kode', 'nama', 'luas', 'penanggung_jawab', 'keterangan', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function ruangs(): HasMany
    {
        return $this->hasMany(Ruang::class, 'kawasan_id');
    }
}
