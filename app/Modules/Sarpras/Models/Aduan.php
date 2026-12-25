<?php

namespace App\Modules\Sarpras\Models;

use Illuminate\Database\Eloquent\Model;

class Aduan extends Model
{
    protected $table = 'sarpras_aduan';

    protected $fillable = [
        'kode_tiket',
        'nama_pelapor',
        'no_wa',
        'kawasan',
        'latitude',
        'longitude',
        'jenis',
        'detail',
        'foto_path',
        'foto_selesai_path',
        'status',
        'petugas',
        'catatan_verifikasi',
        'catatan_admin',
        'alasan_tolak',
        'gcal_event_id',
        'verified_at',
        'completed_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'verified_at' => 'datetime',
        'completed_at' => 'datetime',
    ];
}
