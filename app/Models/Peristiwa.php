<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peristiwa extends Model
{
    protected $table = 'peristiwa';

    public const JENIS = [
        'HAMIL' => 'Mulai Hamil',
        'MELAHIRKAN' => 'Melahirkan',
        'KELAHIRAN' => 'Kelahiran Bayi',
        'NIFAS_SELESAI' => 'Masa Nifas Selesai',
        'MENYUSUI_SELESAI' => 'Berhenti Menyusui',
        'KEHAMILAN_SELESAI' => 'Kehamilan Berakhir Tanpa Kelahiran',
        'KEMATIAN' => 'Kematian',
    ];

    protected $fillable = [
        'keluarga_id', 'anggota_id', 'jenis', 'tanggal',
        'nama_bayi', 'jenis_kelamin_bayi', 'akte_kelahiran',
        'nama_meninggal', 'status_meninggal', 'jenis_kelamin_meninggal',
        'sebab_meninggal', 'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'akte_kelahiran' => 'boolean',
    ];

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class);
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    /**
     * Menyentuh keluarga induk setiap peristiwa berubah. Ini membuat halaman
     * ubah keluarga dapat mendeteksi bahwa data berubah sejak formulir dibuka.
     */
    protected static function booted(): void
    {
        static::saved(fn (Peristiwa $peristiwa) => $peristiwa->keluarga?->touch());
        static::deleted(fn (Peristiwa $peristiwa) => $peristiwa->keluarga?->touch());
    }
}
