<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KegiatanAnggota extends Model
{
    protected $table = 'kegiatan_anggota';

    public $timestamps = false;

    protected $fillable = ['anggota_id', 'kegiatan', 'ikut', 'keterangan'];

    protected $casts = ['ikut' => 'boolean'];

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }
}
