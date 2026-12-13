<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Keluarga extends Model
{
    protected $table = 'keluarga';

    protected $fillable = [
        'dasawisma_id', 'no_kk', 'nama_kepala', 'jumlah_kk', 'alamat', 'status_data',
        'makanan_pokok', 'punya_jamban', 'jenis_jamban', 'jumlah_jamban',
        'sumber_air', 'tempat_sampah', 'saluran_air_limbah', 'kriteria_rumah',
        'ikut_up2k', 'jenis_usaha_up2k', 'usaha_kesehatan_lingkungan', 'catatan',
    ];

    protected $casts = [
        'jumlah_kk' => 'integer',
        'punya_jamban' => 'boolean',
        'tempat_sampah' => 'boolean',
        'saluran_air_limbah' => 'boolean',
        'ikut_up2k' => 'boolean',
        'usaha_kesehatan_lingkungan' => 'boolean',
    ];

    public function dasawisma(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'dasawisma_id');
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(Anggota::class)->orderBy('urutan')->orderBy('id');
    }

    public function hatinyaPkk(): HasMany
    {
        return $this->hasMany(HatinyaPkk::class);
    }

    public function industriRumahTangga(): HasMany
    {
        return $this->hasMany(IndustriRumahTangga::class);
    }

    public function peristiwa(): HasMany
    {
        return $this->hasMany(Peristiwa::class)->orderBy('tanggal');
    }

    /** Nama suami untuk kolom Rekap Bumil: anggota laki-laki berstatus Suami, atau kepala keluarga laki-laki. */
    public function namaSuami(): ?string
    {
        $suami = $this->anggota->first(function (Anggota $a) {
            return $a->jenis_kelamin === 'L'
                && in_array(strtolower(trim((string) $a->status_dalam_keluarga)), ['suami', 'kepala keluarga'], true);
        });

        return $suami?->nama;
    }
}
