<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrafFormulir extends Model
{
    protected $table = 'draf_formulir';

    protected $fillable = ['pengguna_id', 'keluarga_id', 'isi'];

    protected $casts = ['isi' => 'array'];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class);
    }
}
