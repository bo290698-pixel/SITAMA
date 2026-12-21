<?php

namespace App\Modules\Sarpras\Models;

use Illuminate\Database\Eloquent\Model;

class Aset extends Model
{
    protected $table = 'sarpras_aset';

    protected $fillable = [
        'kode', 'nama', 'kategori', 'lokasi', 'kondisi', 'penanggung_jawab', 'status', 'catatan',
    ];

    public const KATEGORI = ['Elektronik', 'Furnitur', 'Kendaraan', 'Ruang & Bangunan'];
    public const KONDISI = ['baik' => 'Baik', 'rusak_ringan' => 'Rusak Ringan', 'rusak_berat' => 'Rusak Berat'];
    public const STATUS = ['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'diperbaiki' => 'Diperbaiki'];
}
