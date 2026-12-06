<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    protected $table = 'wilayah';

    protected $fillable = ['induk_id', 'tingkat', 'nama'];

    public const TINGKAT = ['DESA', 'DUSUN', 'RW', 'RT', 'DASAWISMA'];

    public function induk(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'induk_id');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(Wilayah::class, 'induk_id')->orderBy('nama');
    }

    public function keluarga(): HasMany
    {
        return $this->hasMany(Keluarga::class, 'dasawisma_id');
    }

    /** Seluruh keturunan wilayah ini, termasuk dirinya sendiri. */
    public function keturunan(bool $termasukDiri = true): array
    {
        $hasil = $termasukDiri ? [$this] : [];
        foreach ($this->anak as $anak) {
            $hasil = array_merge($hasil, $anak->keturunan(true));
        }
        return $hasil;
    }

    /** Jumlah keturunan pada satu jenjang, misalnya jumlah RT di bawah RW. */
    public function jumlahTurunan(string $tingkat): int
    {
        return collect($this->keturunan(false))
            ->where('tingkat', $tingkat)
            ->count();
    }

    /** Id seluruh kelompok Dasawisma di bawah wilayah ini. */
    public function idDasawismaDiBawahnya(): array
    {
        if ($this->tingkat === 'DASAWISMA') {
            return [$this->id];
        }
        return collect($this->keturunan())
            ->where('tingkat', 'DASAWISMA')
            ->pluck('id')
            ->all();
    }

    /** Nama lengkap berjenjang, misalnya "Dusun Krajan / RW 01 / RT 02 / Dasawisma Melati". */
    public function namaLengkap(): string
    {
        $bagian = [$this->namaLengkapSatu()];
        $induk = $this->induk;
        while ($induk) {
            array_unshift($bagian, $induk->namaLengkapSatu());
            $induk = $induk->induk;
        }
        return implode(' / ', $bagian);
    }

    /** Nama ringkas untuk tabel, misalnya "RT 01 / Dasawisma Melati". */
    public function namaRingkas(): string
    {
        if (! $this->induk) {
            return $this->namaLengkapSatu();
        }

        return $this->induk->namaLengkapSatu() . ' / ' . $this->namaLengkapSatu();
    }

    public function namaLengkapSatu(): string
    {
        $label = match ($this->tingkat) {
            'DESA' => 'Desa',
            'DUSUN' => 'Dusun',
            'RW' => 'RW',
            'RT' => 'RT',
            'DASAWISMA' => 'Dasawisma',
            default => '',
        };
        return trim($label . ' ' . $this->nama);
    }
}
