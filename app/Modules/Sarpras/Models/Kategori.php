<?php

namespace App\Modules\Sarpras\Models;

use Illuminate\Database\Eloquent\Model;

class Kategori extends Model
{
    protected $table = 'sarpras_kategori';

    protected $fillable = ['kode', 'nama', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
