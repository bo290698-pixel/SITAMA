<?php

namespace App\Modules\Kontroling\Models;

use Illuminate\Database\Eloquent\Model;

class Tugas extends Model
{
    protected $table = 'ctrl_tugas';

    protected $fillable = ['judul', 'modul', 'pic', 'tenggat', 'status', 'user_id'];

    protected $casts = ['tenggat' => 'date'];

    public const MODUL = ['sdm' => 'SDM', 'keuangan' => 'Keuangan', 'sarpras' => 'Sarpras'];
    public const STATUS = ['belum_selesai' => 'Belum Selesai', 'proses' => 'Proses', 'selesai' => 'Selesai'];
}
