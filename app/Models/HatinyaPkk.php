<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HatinyaPkk extends Model
{
    protected $table = 'hatinya_pkk';

    protected $fillable = ['keluarga_id', 'kategori', 'komoditi', 'jumlah'];

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class);
    }
}
