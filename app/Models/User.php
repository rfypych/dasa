<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    /**
     * Seluruh peran boleh masuk panel. Batas kewenangan diatur per resource
     * dan per kelompok Dasawisma, bukan dengan menolak seluruh panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public const PERAN = [
        'ADMIN' => 'Admin Desa',
        'PENGURUS' => 'Pengurus PKK',
        'KADER' => 'Kader Dasawisma',
    ];

    protected $fillable = [
        'name', 'username', 'email', 'password', 'peran', 'dasawisma_id', 'wilayah_id',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function dasawisma(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'dasawisma_id');
    }

    /** Wilayah tanggung jawab pengurus (RT/RW/Dusun); kosong berarti seluruh desa. */
    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    /** Wilayah yang menjadi patokan tampilan pengguna, untuk sapaan dan judul rekap. */
    public function lingkupWilayah(): ?Wilayah
    {
        return $this->adalahKader() ? $this->dasawisma : $this->wilayah;
    }

    /**
     * Id kelompok Dasawisma yang boleh dilihat pengguna.
     *
     * Null berarti tanpa batas (Admin Desa dan Pengurus tanpa lingkup).
     * Array kosong berarti tidak ada kelompok yang boleh dilihat.
     *
     * @return array<int>|null
     */
    public function idDasawismaTerlihat(): ?array
    {
        if ($this->adalahAdmin()) {
            return null;
        }

        if ($this->adalahKader()) {
            return $this->dasawisma_id ? [(int) $this->dasawisma_id] : [];
        }

        if (! $this->wilayah_id) {
            return null;
        }

        return $this->wilayah?->idDasawismaDiBawahnya() ?? [];
    }

    public function bolehMelihatDasawisma(?int $dasawismaId): bool
    {
        $daftar = $this->idDasawismaTerlihat();

        return $daftar === null || in_array((int) $dasawismaId, $daftar, true);
    }

    /**
     * Id wilayah yang boleh dilihat pada tabel dan bagan wilayah.
     *
     * Null berarti tanpa batas (Admin Desa dan Pengurus tanpa lingkup).
     * Pengurus dengan lingkup hanya melihat wilayah tanggung jawabnya
     * beserta seluruh cabang di bawahnya.
     *
     * @return array<int>|null
     */
    public function idWilayahTerlihat(): ?array
    {
        if ($this->adalahKader()) {
            return $this->dasawisma_id ? [(int) $this->dasawisma_id] : [];
        }

        if ($this->adalahAdmin() || ! $this->wilayah_id) {
            return null;
        }

        $akarId = (int) $this->wilayah_id;
        $semua = Wilayah::query()->get(['id', 'induk_id']);

        if (! $semua->contains(fn (Wilayah $wilayah): bool => (int) $wilayah->id === $akarId)) {
            return [];
        }

        $perInduk = $semua->groupBy(fn (Wilayah $wilayah): int => (int) ($wilayah->induk_id ?? 0));

        $hasil = [];
        $antre = [$akarId];

        while ($antre !== []) {
            $id = (int) array_pop($antre);

            if (in_array($id, $hasil, true)) {
                continue;
            }

            $hasil[] = $id;

            foreach ($perInduk->get($id, collect()) as $anak) {
                $antre[] = (int) $anak->id;
            }
        }

        return $hasil;
    }

    public function adalahAdmin(): bool
    {
        return $this->peran === 'ADMIN';
    }

    public function adalahPengurus(): bool
    {
        return in_array($this->peran, ['ADMIN', 'PENGURUS'], true);
    }

    public function adalahKader(): bool
    {
        return $this->peran === 'KADER';
    }
}
