<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Riwayat extends Model
{
    protected $table = 'riwayat';

    protected $fillable = ['pengguna_id', 'aksi', 'entitas', 'entitas_id', 'keterangan'];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public static function catat(string $aksi, ?string $entitas = null, ?int $entitasId = null, ?string $keterangan = null): void
    {
        static::create([
            'pengguna_id' => auth()->id(),
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'keterangan' => $keterangan,
        ]);
    }
}
