<?php

namespace App\Modules\Sarpras\Models;

use Illuminate\Database\Eloquent\Model;

class KodeSetting extends Model
{
    protected $table = 'sarpras_kode_setting';

    protected $fillable = ['prefix', 'separator', 'digit_length', 'include_year'];

    protected $casts = [
        'digit_length' => 'integer',
        'include_year' => 'boolean',
    ];

    public static function current(): self
    {
        return static::first() ?? new self([
            'prefix' => 'SPT',
            'separator' => '-',
            'digit_length' => 4,
            'include_year' => false,
        ]);
    }

    public function generateNextCode(?string $kategoriKode = null): string
    {
        $parts = [strtoupper($this->prefix ?: 'SPT')];
        if ($kategoriKode) {
            $parts[] = strtoupper($kategoriKode);
        }
        if ($this->include_year) {
            $parts[] = date('Y');
        }
        $nextNumber = (int) Aset::max('id') + 1;
        $parts[] = str_pad((string) $nextNumber, max(2, min(8, $this->digit_length ?: 4)), '0', STR_PAD_LEFT);

        return implode($this->separator ?? '-', $parts);
    }

    public function previewCode(?string $kategoriKode = null): string
    {
        $parts = [strtoupper($this->prefix ?: 'SPT')];
        if ($kategoriKode) {
            $parts[] = strtoupper($kategoriKode);
        }
        if ($this->include_year) {
            $parts[] = date('Y');
        }
        $parts[] = str_pad('1', max(2, min(8, $this->digit_length ?: 4)), '0', STR_PAD_LEFT);

        return implode($this->separator ?? '-', $parts);
    }
}
