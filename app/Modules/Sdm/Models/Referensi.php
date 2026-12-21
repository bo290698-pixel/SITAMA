<?php

namespace App\Modules\Sdm\Models;

use Illuminate\Database\Eloquent\Model;

class Referensi extends Model
{
    protected $table = 'sdm_referensi';

    protected $fillable = ['kategori', 'kode', 'nama', 'urutan', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
