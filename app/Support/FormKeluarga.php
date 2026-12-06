<?php

namespace App\Support;

use App\Models\Anggota;
use App\Models\HatinyaPkk;
use App\Models\IndustriRumahTangga;
use App\Models\KegiatanAnggota;
use App\Models\Keluarga;
use App\Models\Peristiwa;
use App\Models\Riwayat;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menjembatani formulir Filament dengan tabel anak keluarga.
 *
 * Formulir memakai satu keadaan datar: keluarga, anggota (dengan kegiatan di
 * dalamnya), hatinya, industri, dan peristiwa. Saat disimpan, seluruh tabel
 * anak ditulis ulang dari formulir, sama seperti formulir Blade lama. Dengan
 * begitu formulir tetap menjadi satu-satunya sumber kebenaran isian.
 */
class FormKeluarga
{
    /** Mengisi keadaan formulir dari keluarga yang sudah tersimpan. */
    public static function isi(Keluarga $keluarga): array
    {
        // `load()` dipakai, bukan `loadMissing()`, supaya data anak yang sudah
        // pernah dimuat (misalnya tepat setelah dibuat) tidak tampil basi.
        $keluarga->load(['anggota.kegiatan', 'hatinyaPkk', 'industriRumahTangga', 'peristiwa']);

        $anggota = [];
        $posisiAnggota = [];
        foreach ($keluarga->anggota as $i => $a) {
            $posisiAnggota[$a->id] = (string) $i;
            $kegiatan = [];
            foreach (Pilihan::kegiatan() as $slug => $label) {
                $baris = $a->kegiatan->firstWhere('kegiatan', $label);
                $kegiatan[$slug] = [
                    'ikut' => (bool) $baris?->ikut,
                    'keterangan' => $baris?->keterangan ?? '',
                ];
            }

            $anggota[(string) $a->id] = [
                'nama' => $a->nama,
                'nik' => $a->nik,
                'no_registrasi' => $a->no_registrasi,
                'jabatan_pkk' => $a->jabatan_pkk,
                'jenis_kelamin' => $a->jenis_kelamin,
                'tempat_lahir' => $a->tempat_lahir,
                'tanggal_lahir' => $a->tanggal_lahir?->format('Y-m-d'),
                'status_perkawinan' => $a->status_perkawinan,
                'status_dalam_keluarga' => $a->status_dalam_keluarga,
                'agama' => $a->agama,
                'alamat' => $a->alamat,
                'pendidikan' => $a->pendidikan,
                'pekerjaan' => $a->pekerjaan,
                'berkebutuhan_khusus' => (bool) $a->berkebutuhan_khusus,
                'akseptor_kb' => (bool) $a->akseptor_kb,
                'jenis_kb' => $a->jenis_kb,
                'ikut_posyandu' => (bool) $a->ikut_posyandu,
                'frekuensi_posyandu' => $a->frekuensi_posyandu,
                'ikut_bkb' => (bool) $a->ikut_bkb,
                'punya_tabungan' => (bool) $a->punya_tabungan,
                'ikut_kelompok_belajar' => (bool) $a->ikut_kelompok_belajar,
                'jenis_kelompok_belajar' => $a->jenis_kelompok_belajar,
                'ikut_paud' => (bool) $a->ikut_paud,
                'ikut_koperasi' => (bool) $a->ikut_koperasi,
                'jenis_koperasi' => $a->jenis_koperasi,
                'ikut_pangan' => (bool) $a->ikut_pangan,
                'ikut_sandang' => (bool) $a->ikut_sandang,
                'ikut_perencanaan_sehat' => (bool) $a->ikut_perencanaan_sehat,
                'kegiatan' => $kegiatan,
            ];
        }

        $hatinya = $keluarga->hatinyaPkk
            ->map(fn (HatinyaPkk $h) => $h->only(['kategori', 'komoditi', 'jumlah']))
            ->values()
            ->all();

        $industri = $keluarga->industriRumahTangga
            ->map(fn (IndustriRumahTangga $h) => $h->only(['kategori', 'komoditi', 'jumlah']))
            ->values()
            ->all();

        $peristiwa = $keluarga->peristiwa
            ->map(fn (Peristiwa $p) => [
                'jenis' => $p->jenis,
                'tanggal' => $p->tanggal?->format('Y-m-d'),
                'anggota_indeks' => $p->anggota_id !== null ? ($posisiAnggota[$p->anggota_id] ?? null) : null,
                'nama_bayi' => $p->nama_bayi,
                'jenis_kelamin_bayi' => $p->jenis_kelamin_bayi,
                'akte_kelahiran' => (bool) $p->akte_kelahiran,
                'nama_meninggal' => $p->nama_meninggal,
                'status_meninggal' => $p->status_meninggal,
                'jenis_kelamin_meninggal' => $p->jenis_kelamin_meninggal,
                'sebab_meninggal' => $p->sebab_meninggal,
                'keterangan' => $p->keterangan,
            ])
            ->values()
            ->all();

        return [
            'anggota' => $anggota,
            'hatinya' => $hatinya,
            'industri' => $industri,
            'peristiwa' => $peristiwa,
        ];
    }

    /** Membuat keluarga beserta seluruh data anaknya. */
    public static function buat(array $data): Keluarga
    {
        // Satu keluarga ditulis dalam satu transaksi. Bila salah satu anggota
        // atau peristiwa gagal disimpan, keluarga tidak tertinggal setengah jadi.
        try {
            return DB::transaction(function () use ($data): Keluarga {
                $anak = static::ambilAnak($data);
                $data['status_data'] = 'TERDATA';
                $keluarga = Keluarga::create(static::bersihkan($data));
                static::simpanAnak($keluarga, $anak);

                Riwayat::catat('Tambah keluarga', 'keluarga', $keluarga->id, $keluarga->nama_kepala);

                return $keluarga;
            });
        } catch (QueryException $e) {
            throw static::galatDuplikat($e) ?? $e;
        }
    }

    /** Memperbarui keluarga dan menulis ulang seluruh data anaknya. */
    public static function perbarui(Keluarga $keluarga, array $data): Keluarga
    {
        // Tabel anak dihapus lalu dibuat ulang. Transaksi memastikan data lama
        // kembali utuh bila salah satu baris baru gagal disimpan.
        try {
            return DB::transaction(function () use ($keluarga, $data): Keluarga {
                $anak = static::ambilAnak($data);
                $keluarga->update(static::bersihkan($data));
                static::simpanAnak($keluarga, $anak);

                Riwayat::catat('Ubah keluarga', 'keluarga', $keluarga->id, $keluarga->nama_kepala);

                return $keluarga;
            });
        } catch (QueryException $e) {
            throw static::galatDuplikat($e) ?? $e;
        }
    }

    /**
     * Menerjemahkan galat batasan unik menjadi pesan yang bisa dibaca pengguna.
     * Nomor KK dan NIK adalah dua kolom unik pada jalur simpan ini.
     */
    private static function galatDuplikat(QueryException $e): ?ValidationException
    {
        $pesan = $e->getMessage();
        $duplikat = $e->getCode() === '23000'
            || str_contains($pesan, 'UNIQUE constraint failed')
            || str_contains($pesan, 'Duplicate entry');

        if (! $duplikat) {
            return null;
        }

        if (str_contains($pesan, 'anggota_nik_unique') || str_contains($pesan, 'anggota.nik')) {
            return ValidationException::withMessages([
                'data.anggota' => 'NIK tersebut sudah dipakai anggota lain. Periksa kembali isian NIK.',
            ]);
        }

        return ValidationException::withMessages([
            'data.no_kk' => 'Nomor KK tersebut sudah dipakai keluarga lain. Periksa kembali isian nomor KK.',
        ]);
    }

    /** @return array{anggota: array, hatinya: array, industri: array, peristiwa: array} */
    private static function ambilAnak(array $data): array
    {
        return [
            'anggota' => $data['anggota'] ?? [],
            'hatinya' => $data['hatinya'] ?? [],
            'industri' => $data['industri'] ?? [],
            'peristiwa' => $data['peristiwa'] ?? [],
        ];
    }

    private static function simpanAnak(Keluarga $keluarga, array $anak): void
    {
        // Anak lama dihapus lebih dulu supaya formulir selalu menang.
        $keluarga->peristiwa()->delete();
        foreach ($keluarga->anggota as $anggotaLama) {
            $anggotaLama->kegiatan()->delete();
        }
        $keluarga->anggota()->delete();
        $keluarga->hatinyaPkk()->delete();
        $keluarga->industriRumahTangga()->delete();

        $petaAnggota = [];
        $urutan = 0;

        foreach ($anak['anggota'] as $kunci => $baris) {
            if (! is_array($baris) || trim((string) ($baris['nama'] ?? '')) === '') {
                continue;
            }

            $kegiatan = $baris['kegiatan'] ?? [];
            unset($baris['kegiatan'], $baris['kegiatan_slug']);

            $baris = static::bersihkan($baris);
            $baris['keluarga_id'] = $keluarga->id;
            $baris['urutan'] = $urutan++;
            $anggota = Anggota::create($baris);
            $petaAnggota[$kunci] = $anggota->id;

            foreach (Pilihan::kegiatan() as $slug => $label) {
                $keg = $kegiatan[$slug] ?? [];
                KegiatanAnggota::create([
                    'anggota_id' => $anggota->id,
                    'kegiatan' => $label,
                    'ikut' => (bool) ($keg['ikut'] ?? false),
                    'keterangan' => filled($keg['keterangan'] ?? null) ? $keg['keterangan'] : null,
                ]);
            }
        }

        foreach ($anak['hatinya'] as $baris) {
            if (! is_array($baris)) {
                continue;
            }
            if (trim((string) ($baris['kategori'] ?? '')) === '' && trim((string) ($baris['komoditi'] ?? '')) === '') {
                continue;
            }
            $baris = static::bersihkan($baris);
            HatinyaPkk::create([
                'keluarga_id' => $keluarga->id,
                'kategori' => $baris['kategori'] ?? null,
                'komoditi' => $baris['komoditi'] ?? null,
                'jumlah' => $baris['jumlah'] ?? null,
            ]);
        }

        foreach ($anak['industri'] as $baris) {
            if (! is_array($baris)) {
                continue;
            }
            if (trim((string) ($baris['kategori'] ?? '')) === '' && trim((string) ($baris['komoditi'] ?? '')) === '') {
                continue;
            }
            $baris = static::bersihkan($baris);
            IndustriRumahTangga::create([
                'keluarga_id' => $keluarga->id,
                'kategori' => $baris['kategori'] ?? null,
                'komoditi' => $baris['komoditi'] ?? null,
                'jumlah' => $baris['jumlah'] ?? null,
            ]);
        }

        foreach ($anak['peristiwa'] as $baris) {
            if (! is_array($baris)) {
                continue;
            }
            $tanggal = $baris['tanggal'] ?? null;
            $jenis = (string) ($baris['jenis'] ?? '');
            if (blank($tanggal) || ! array_key_exists($jenis, Peristiwa::JENIS)) {
                continue;
            }

            $indeks = $baris['anggota_indeks'] ?? null;
            unset($baris['anggota_indeks']);

            $baris = static::bersihkan($baris);
            $baris['keluarga_id'] = $keluarga->id;
            $baris['anggota_id'] = filled($indeks) ? ($petaAnggota[$indeks] ?? null) : null;

            Peristiwa::create($baris);
        }
    }

    /** String kosong menjadi null, kecuali kolom boolean yang tetap false. */
    private static function bersihkan(array $data): array
    {
        unset(
            $data['anggota'],
            $data['hatinya'],
            $data['industri'],
            $data['peristiwa'],
        );

        foreach ($data as $kunci => $nilai) {
            if ($nilai === '') {
                $data[$kunci] = null;
            }
        }

        return $data;
    }
}
