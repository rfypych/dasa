<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Periode extends Model
{
    protected $table = 'periode';

    protected $fillable = ['nama', 'tanggal_mulai', 'tanggal_selesai', 'terkunci'];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'terkunci' => 'boolean',
    ];

    /**
     * Keadaan periode pada satu tanggal.
     *
     * Terkunci selalu menang: periode yang dikunci tetap berstatus TERKUNCI
     * meskipun tanggalnya sudah lewat. Urutan lainnya mengikuti rentang
     * tanggal, dan periode tanpa tanggal dianggap berjalan.
     *
     * @return string AKTIF, TERKUNCI, SELESAI, atau BELUM
     */
    public function statusPada(\DateTimeInterface|string|null $tanggal = null): string
    {
        if ($this->terkunci) {
            return 'TERKUNCI';
        }

        $acuan = $tanggal === null ? now() : Carbon::parse($tanggal);

        if ($this->tanggal_mulai && $acuan->lt($this->tanggal_mulai->copy()->startOfDay())) {
            return 'BELUM';
        }

        if ($this->tanggal_selesai && $acuan->gt($this->tanggal_selesai->copy()->endOfDay())) {
            return 'SELESAI';
        }

        return 'AKTIF';
    }

    /** Nama keadaan dalam Bahasa Indonesia, dipakai lencana di halaman Pengaturan. */
    public function statusLabel(\DateTimeInterface|string|null $tanggal = null): string
    {
        return [
            'TERKUNCI' => 'Terkunci',
            'SELESAI' => 'Selesai',
            'BELUM' => 'Belum mulai',
            'AKTIF' => 'Aktif',
        ][$this->statusPada($tanggal)];
    }

    /** Warna lencana Filament untuk keadaan periode. */
    public function statusColor(\DateTimeInterface|string|null $tanggal = null): string
    {
        return [
            'TERKUNCI' => 'danger',
            'SELESAI' => 'gray',
            'BELUM' => 'warning',
            'AKTIF' => 'success',
        ][$this->statusPada($tanggal)];
    }

    public static function adaYangTerkunciUntuk(\DateTimeInterface $tanggal): bool
    {
        return static::where('terkunci', true)
            ->where(function ($q) use ($tanggal) {
                $q->whereNull('tanggal_mulai')->orWhere('tanggal_mulai', '<=', $tanggal);
            })
            ->where(function ($q) use ($tanggal) {
                $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $tanggal);
            })
            ->exists();
    }
}
