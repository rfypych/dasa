<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Anggota extends Model
{
    protected $table = 'anggota';

    /** Tujuh kegiatan warga persis menurut sheet Kegiatan Warga (Lampiran 4.14.1b) pada workbook resmi. */
    public const KEGIATAN = [
        'Penghayatan dan Pengamalan Pancasila',
        'Kerjabakti',
        'Rukun Kematian',
        'Kegiatan Keagamaan',
        'Jimpitan',
        'Arisan',
        'Lain Lain',
    ];

    protected $fillable = [
        'keluarga_id', 'urutan', 'no_registrasi', 'nik', 'nama', 'jabatan_pkk',
        'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'status_perkawinan',
        'status_dalam_keluarga', 'agama', 'alamat', 'pendidikan', 'pekerjaan',
        'berkebutuhan_khusus', 'akseptor_kb', 'jenis_kb', 'ikut_posyandu', 'frekuensi_posyandu',
        'ikut_bkb', 'punya_tabungan', 'ikut_kelompok_belajar',
        'jenis_kelompok_belajar', 'ikut_paud', 'ikut_koperasi', 'jenis_koperasi',
        'ikut_pangan', 'ikut_sandang', 'ikut_perencanaan_sehat',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'berkebutuhan_khusus' => 'boolean',
        'akseptor_kb' => 'boolean',
        'ikut_posyandu' => 'boolean',
        'ikut_bkb' => 'boolean',
        'punya_tabungan' => 'boolean',
        'ikut_kelompok_belajar' => 'boolean',
        'ikut_paud' => 'boolean',
        'ikut_koperasi' => 'boolean',
        'ikut_pangan' => 'boolean',
        'ikut_sandang' => 'boolean',
        'ikut_perencanaan_sehat' => 'boolean',
    ];

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class);
    }

    public function kegiatan(): HasMany
    {
        return $this->hasMany(KegiatanAnggota::class);
    }

    public function peristiwa(): HasMany
    {
        return $this->hasMany(Peristiwa::class);
    }

    /** Umur dalam tahun penuh pada tanggal acuan. */
    public function umurPada(Carbon $acuan): ?int
    {
        if (! $this->tanggal_lahir) {
            return null;
        }

        return $this->tanggal_lahir->diffInYears($acuan, false) >= 0
            ? (int) $this->tanggal_lahir->diffInYears($acuan)
            : null;
    }

    public function daftarKegiatanIkut(): array
    {
        return $this->kegiatan->where('ikut', true)->pluck('kegiatan')->all();
    }
}
