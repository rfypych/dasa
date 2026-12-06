<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndustriRumahTangga extends Model
{
    protected $table = 'industri_rumah_tangga';

    protected $fillable = ['keluarga_id', 'kategori', 'komoditi', 'jumlah'];

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class);
    }
}
