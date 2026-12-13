<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\DrafFormulir;
use App\Models\HatinyaPkk;
use App\Models\IndustriRumahTangga;
use App\Models\KegiatanAnggota;
use App\Models\Keluarga;
use App\Models\Periode;
use App\Models\Peristiwa;
use App\Models\Riwayat;
use App\Models\Wilayah;
use App\Services\RekapService;
use App\Services\StatusKehamilan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KeluargaController extends Controller
{
    /* ---------------- Cakupan akses ---------------- */

    private function dasawismaYangBoleh(Request $request): array
    {
        $pengguna = $request->user();
        if ($pengguna->adalahKader()) {
            return $pengguna->dasawisma_id ? [$pengguna->dasawisma_id] : [];
        }

        return Wilayah::where('tingkat', 'DASAWISMA')->pluck('id')->all();
    }

    private function pastikanBoleh(Request $request, Keluarga $keluarga): void
    {
        if (! in_array($keluarga->dasawisma_id, $this->dasawismaYangBoleh($request), true)) {
            abort(403, 'Keluarga ini berada di kelompok Dasawisma lain, jadi tidak dapat dibuka dengan akun Anda.');
        }
    }

    private function pastikanTidakTerkunci(): void
    {
        if (Periode::adaYangTerkunciUntuk(now())) {
            throw ValidationException::withMessages([
                'periode' => 'Periode pendataan yang mencakup hari ini sedang dikunci, jadi data belum dapat diubah. Minta Admin Desa membuka kunci periode bila memang perlu ada perubahan.',
            ]);
        }
    }

    /* ---------------- Daftar dan rincian ---------------- */

    public function index(Request $request)
    {
        $ids = $this->dasawismaYangBoleh($request);
        $cari = trim((string) $request->query('cari', ''));
        $dasawismaDipilih = $request->query('dasawisma_id');

        $query = Keluarga::with(['dasawisma', 'anggota'])
            ->whereIn('dasawisma_id', $ids)
            ->where('status_data', '!=', 'ARSIP')
            ->orderBy('nama_kepala');
        if ($cari !== '') {
            $query->where(fn ($q) => $q->where('nama_kepala', 'like', "%{$cari}%")->orWhere('no_kk', 'like', "%{$cari}%"));
        }
        if ($dasawismaDipilih && in_array((int) $dasawismaDipilih, $ids, true)) {
            $query->where('dasawisma_id', (int) $dasawismaDipilih);
        }
        $keluarga = $query->paginate(25)->withQueryString();
        $daftarDasawisma = Wilayah::with('induk.induk.induk')
            ->where('tingkat', 'DASAWISMA')->whereIn('id', $ids)->orderBy('nama')->get();

        return view('keluarga.index', compact('keluarga', 'cari', 'daftarDasawisma', 'dasawismaDipilih'));
    }

    public function show(Request $request, Keluarga $keluarga)
    {
        $this->pastikanBoleh($request, $keluarga);
        $keluarga->load(['dasawisma', 'anggota.kegiatan', 'hatinyaPkk', 'industriRumahTangga', 'peristiwa.anggota']);
        // Bagian D formulir: ringkasan keluarga yang selalu dihitung, tidak pernah diketik.
        $ringkasan = RekapService::untukTanggal()->ringkasanKeluarga($keluarga);
        $statusAnggota = StatusKehamilan::petaUntukKeluarga($keluarga, now());

        return view('keluarga.tampil', compact('keluarga', 'ringkasan', 'statusAnggota'));
    }

    /* ---------------- Formulir Pendataan Terpadu ---------------- */

    public function create(Request $request)
    {
        $form = $this->formKosong();
        $draf = $this->ambilDraf($request, null);
        $dariDraf = false;
        if ($draf) {
            $form = $draf;
            $dariDraf = true;
        }
        // Isian yang baru saja ditolak validasi dikembalikan apa adanya, agar
        // kader tidak perlu mengetik ulang seluruh formulir.
        if ($lama = $this->formDariIsianLama($request)) {
            $form = $lama;
            $dariDraf = false;
        }

        return view('keluarga.formulir', [
            'form' => $form,
            'keluarga' => null,
            'ringkasan' => null,
            'dariDraf' => $dariDraf,
            'daftarDasawisma' => $this->pilihanDasawisma($request),
            'fokus' => $request->query('fokus'),
        ]);
    }

    public function edit(Request $request, Keluarga $keluarga)
    {
        $this->pastikanBoleh($request, $keluarga);
        $form = $this->formDariModel($keluarga);
        $dariDraf = false;
        $draf = $this->ambilDraf($request, $keluarga->id);
        if ($draf) {
            $form = $draf;
            $dariDraf = true;
        }
        if ($lama = $this->formDariIsianLama($request)) {
            $form = $lama;
            $dariDraf = false;
        }

        return view('keluarga.formulir', [
            'form' => $form,
            'keluarga' => $keluarga,
            'ringkasan' => RekapService::untukTanggal()->ringkasanKeluarga($keluarga),
            'dariDraf' => $dariDraf,
            'daftarDasawisma' => $this->pilihanDasawisma($request),
            'fokus' => $request->query('fokus'),
        ]);
    }

    public function store(Request $request)
    {
        $this->pastikanTidakTerkunci();
        $data = $this->normalisasiDanValidasi($request);
        $keluarga = DB::transaction(function () use ($data) {
            $keluarga = Keluarga::create($data['keluarga']);
            $this->simpanAnak($keluarga, $data);
            Riwayat::catat('Tambah keluarga', 'keluarga', $keluarga->id, $keluarga->nama_kepala);

            return $keluarga;
        });
        $this->hapusDraf($request, null);

        return redirect()->route('keluarga.show', $keluarga)
            ->with('berhasil', 'Data keluarga '.$keluarga->nama_kepala.' sudah disimpan. Seluruh sheet dan rekap mengikuti data ini.');
    }

    public function update(Request $request, Keluarga $keluarga)
    {
        $this->pastikanBoleh($request, $keluarga);
        $this->pastikanTidakTerkunci();
        $data = $this->normalisasiDanValidasi($request);
        DB::transaction(function () use ($data, $keluarga) {
            $keluarga->update($data['keluarga']);
            // Anak data ditulis ulang seluruhnya dari formulir, agar formulir
            // selalu menjadi satu-satunya sumber kebenaran isian.
            $keluarga->anggota()->delete();
            $keluarga->hatinyaPkk()->delete();
            $keluarga->industriRumahTangga()->delete();
            $keluarga->peristiwa()->delete();
            $this->simpanAnak($keluarga, $data);
            Riwayat::catat('Ubah keluarga', 'keluarga', $keluarga->id, $keluarga->nama_kepala);
        });
        $this->hapusDraf($request, $keluarga->id);

        return redirect()->route('keluarga.show', $keluarga)
            ->with('berhasil', 'Perubahan data keluarga '.$keluarga->nama_kepala.' sudah disimpan. Seluruh sheet dan rekap mengikuti data ini.');
    }

    /* ---------------- Arsip ---------------- */

    public function formulirArsip(Request $request, Keluarga $keluarga)
    {
        $this->pastikanBoleh($request, $keluarga);

        return view('keluarga.arsip', compact('keluarga'));
    }

    public function arsipkan(Request $request, Keluarga $keluarga)
    {
        $this->pastikanBoleh($request, $keluarga);
        $this->pastikanTidakTerkunci();
        $keluarga->update(['status_data' => 'ARSIP']);
        Riwayat::catat('Arsipkan keluarga', 'keluarga', $keluarga->id, $keluarga->nama_kepala);

        return redirect()->route('keluarga.index')
            ->with('berhasil', 'Keluarga '.$keluarga->nama_kepala.' sudah diarsipkan dan tidak lagi dihitung dalam rekap. Datanya tetap tersimpan dan dapat dikembalikan oleh Pengurus.');
    }

    public function kembalikan(Request $request, Keluarga $keluarga)
    {
        if (! $request->user()->adalahPengurus()) {
            abort(403, 'Hanya Pengurus dan Admin yang dapat mengembalikan keluarga dari arsip.');
        }
        $keluarga->update(['status_data' => 'TERDATA']);
        Riwayat::catat('Kembalikan keluarga dari arsip', 'keluarga', $keluarga->id, $keluarga->nama_kepala);

        return redirect()->route('keluarga.show', $keluarga)
            ->with('berhasil', 'Keluarga '.$keluarga->nama_kepala.' sudah dikembalikan dari arsip dan dihitung kembali dalam rekap.');
    }

    /* ---------------- Draf otomatis ---------------- */

    public function simpanDraf(Request $request)
    {
        $keluargaId = $request->input('keluarga_id') ? (int) $request->input('keluarga_id') : null;
        $isi = $this->normalisasi($request->all());
        DrafFormulir::updateOrCreate(
            ['pengguna_id' => $request->user()->id, 'keluarga_id' => $keluargaId],
            ['isi' => $isi]
        );

        return response()->json(['tersimpan_pukul' => now()->format('H.i')]);
    }

    private function ambilDraf(Request $request, ?int $keluargaId): ?array
    {
        $draf = DrafFormulir::where('pengguna_id', $request->user()->id)
            ->where('keluarga_id', $keluargaId)
            ->first();
        if (! $draf) {
            return null;
        }
        if ($keluargaId) {
            $keluarga = Keluarga::find($keluargaId);
            if ($keluarga && $draf->updated_at->lessThanOrEqualTo($keluarga->updated_at)) {
                return null;
            }
        }

        return $draf->isi;
    }

    private function hapusDraf(Request $request, ?int $keluargaId): void
    {
        DrafFormulir::where('pengguna_id', $request->user()->id)
            ->where('keluarga_id', $keluargaId)->delete();
    }

    /**
     * Mengambil isian formulir yang tersimpan di sesi karena penolakan validasi.
     *
     * Isian mentah dari peramban dilewatkan normalisasi yang sama seperti saat
     * menyimpan, sehingga bentuknya cocok dengan yang diharapkan tampilan.
     */
    private function formDariIsianLama(Request $request): ?array
    {
        if (! $request->session()->hasOldInput()) {
            return null;
        }

        $lama = $request->old();
        unset($lama['_token'], $lama['_method'], $lama['keluarga_id']);

        if (! is_array($lama['keluarga'] ?? null) && empty($lama['anggota'])) {
            return null;
        }

        return $this->normalisasi($lama);
    }

    /* ---------------- Bentuk data formulir ---------------- */

    private function pilihanDasawisma(Request $request): array
    {
        $ids = $this->dasawismaYangBoleh($request);

        return Wilayah::where('tingkat', 'DASAWISMA')->whereIn('id', $ids)->orderBy('nama')->get()
            ->map(fn (Wilayah $w) => ['id' => $w->id, 'label' => $w->namaLengkap()])
            ->all();
    }

    private function formKosong(): array
    {
        return [
            'keluarga' => [
                'dasawisma_id' => null, 'no_kk' => '', 'nama_kepala' => '', 'jumlah_kk' => 1, 'alamat' => '',
                'makanan_pokok' => '', 'punya_jamban' => null, 'jenis_jamban' => '', 'jumlah_jamban' => '',
                'sumber_air' => '', 'tempat_sampah' => null, 'saluran_air_limbah' => null,
                'kriteria_rumah' => '', 'ikut_up2k' => null, 'jenis_usaha_up2k' => '',
                'usaha_kesehatan_lingkungan' => null,
            ],
            'anggota' => [],
            'hatinya' => [],
            'industri' => [],
            'peristiwa' => [],
        ];
    }

    private function formDariModel(Keluarga $keluarga): array
    {
        $keluarga->load(['anggota.kegiatan', 'hatinyaPkk', 'industriRumahTangga', 'peristiwa']);
        $form = $this->formKosong();
        $form['keluarga'] = array_merge($form['keluarga'], $keluarga->only(array_keys($form['keluarga'])));
        $indeksAnggota = [];
        foreach ($keluarga->anggota as $i => $a) {
            $indeksAnggota[$a->id] = $i;
            $baris = $a->only([
                'no_registrasi', 'nik', 'nama', 'jabatan_pkk', 'jenis_kelamin', 'tempat_lahir',
                'status_perkawinan', 'status_dalam_keluarga', 'agama', 'alamat', 'pendidikan', 'pekerjaan',
                'berkebutuhan_khusus',
                'jenis_kb', 'frekuensi_posyandu', 'jenis_kelompok_belajar', 'jenis_koperasi',
                'akseptor_kb', 'ikut_posyandu', 'ikut_bkb', 'punya_tabungan',
                'ikut_kelompok_belajar', 'ikut_paud', 'ikut_koperasi',
                'ikut_pangan', 'ikut_sandang', 'ikut_perencanaan_sehat',
            ]);
            $baris['tanggal_lahir'] = $a->tanggal_lahir?->format('Y-m-d') ?? '';
            $baris['kegiatan'] = [];
            foreach (Anggota::KEGIATAN as $namaKegiatan) {
                $keg = $a->kegiatan->firstWhere('kegiatan', $namaKegiatan);
                $baris['kegiatan'][$namaKegiatan] = [
                    'ikut' => $keg?->ikut ? 1 : 0,
                    'keterangan' => $keg?->keterangan ?? '',
                ];
            }
            $form['anggota'][] = $baris;
        }
        foreach ($keluarga->hatinyaPkk as $h) {
            $form['hatinya'][] = $h->only(['kategori', 'komoditi', 'jumlah']);
        }
        foreach ($keluarga->industriRumahTangga as $h) {
            $form['industri'][] = $h->only(['kategori', 'komoditi', 'jumlah']);
        }
        foreach ($keluarga->peristiwa as $p) {
            $baris = $p->only([
                'jenis', 'nama_bayi', 'jenis_kelamin_bayi', 'akte_kelahiran',
                'nama_meninggal', 'status_meninggal', 'jenis_kelamin_meninggal',
                'sebab_meninggal', 'keterangan',
            ]);
            $baris['tanggal'] = $p->tanggal?->format('Y-m-d') ?? '';
            $baris['anggota_indeks'] = $p->anggota_id !== null ? ($indeksAnggota[$p->anggota_id] ?? '') : '';
            $form['peristiwa'][] = $baris;
        }

        return $form;
    }

    /* ---------------- Normalisasi dan validasi ---------------- */

    /** Menggabungkan isian tanggal tiga kolom (tanggal, bulan, tahun) menjadi satu tanggal. */
    private function gabungTanggal(mixed $nilai): ?string
    {
        if (is_string($nilai)) {
            return $nilai !== '' ? $nilai : null;
        }
        if (is_array($nilai)) {
            $tgl = (int) ($nilai['tgl'] ?? 0);
            $bln = (int) ($nilai['bln'] ?? 0);
            $thn = (int) ($nilai['thn'] ?? 0);
            if ($tgl && $bln && $thn && checkdate($bln, $tgl, $thn)) {
                return sprintf('%04d-%02d-%02d', $thn, $bln, $tgl);
            }
        }

        return null;
    }

    private function boolAtauNull(mixed $nilai): ?bool
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        return in_array($nilai, [1, '1', true, 'true', 'ya'], true);
    }

    private function boolBiasa(mixed $nilai): bool
    {
        return in_array($nilai, [1, '1', true, 'true', 'ya'], true);
    }

    /** Menata ulang masukan formulir menjadi bentuk baku yang siap disimpan dan siap didrafkan. */
    private function normalisasi(array $input): array
    {
        $k = $input['keluarga'] ?? [];
        $form = $this->formKosong();
        $form['keluarga'] = [
            'dasawisma_id' => isset($k['dasawisma_id']) && $k['dasawisma_id'] !== '' ? (int) $k['dasawisma_id'] : null,
            'no_kk' => trim((string) ($k['no_kk'] ?? '')),
            'nama_kepala' => trim((string) ($k['nama_kepala'] ?? '')),
            'jumlah_kk' => max(1, (int) ($k['jumlah_kk'] ?? 1)),
            'alamat' => trim((string) ($k['alamat'] ?? '')),
            'makanan_pokok' => trim((string) ($k['makanan_pokok'] ?? '')),
            'punya_jamban' => $this->boolAtauNull($k['punya_jamban'] ?? null),
            'jenis_jamban' => trim((string) ($k['jenis_jamban'] ?? '')),
            'jumlah_jamban' => isset($k['jumlah_jamban']) && $k['jumlah_jamban'] !== '' ? (int) $k['jumlah_jamban'] : null,
            'sumber_air' => trim((string) ($k['sumber_air'] ?? '')),
            'tempat_sampah' => $this->boolAtauNull($k['tempat_sampah'] ?? null),
            'saluran_air_limbah' => $this->boolAtauNull($k['saluran_air_limbah'] ?? null),
            'kriteria_rumah' => trim((string) ($k['kriteria_rumah'] ?? '')),
            'ikut_up2k' => $this->boolAtauNull($k['ikut_up2k'] ?? null),
            'jenis_usaha_up2k' => trim((string) ($k['jenis_usaha_up2k'] ?? '')),
            'usaha_kesehatan_lingkungan' => $this->boolAtauNull($k['usaha_kesehatan_lingkungan'] ?? null),
        ];

        foreach (($input['anggota'] ?? []) as $a) {
            if (! is_array($a) || trim((string) ($a['nama'] ?? '')) === '') {
                continue;
            }
            $baris = [
                'no_registrasi' => trim((string) ($a['no_registrasi'] ?? '')),
                'nik' => trim((string) ($a['nik'] ?? '')),
                'nama' => trim((string) $a['nama']),
                'jabatan_pkk' => trim((string) ($a['jabatan_pkk'] ?? '')),
                'jenis_kelamin' => ($a['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L',
                'tempat_lahir' => trim((string) ($a['tempat_lahir'] ?? '')),
                'tanggal_lahir' => $this->gabungTanggal($a['tanggal_lahir'] ?? null) ?? '',
                'status_perkawinan' => trim((string) ($a['status_perkawinan'] ?? '')),
                'status_dalam_keluarga' => trim((string) ($a['status_dalam_keluarga'] ?? '')),
                'agama' => trim((string) ($a['agama'] ?? '')),
                'alamat' => trim((string) ($a['alamat'] ?? '')),
                'pendidikan' => trim((string) ($a['pendidikan'] ?? '')),
                'pekerjaan' => trim((string) ($a['pekerjaan'] ?? '')),
                'berkebutuhan_khusus' => $this->boolBiasa($a['berkebutuhan_khusus'] ?? null),
                'akseptor_kb' => $this->boolAtauNull($a['akseptor_kb'] ?? null),
                'jenis_kb' => trim((string) ($a['jenis_kb'] ?? '')),
                'ikut_posyandu' => $this->boolAtauNull($a['ikut_posyandu'] ?? null),
                'frekuensi_posyandu' => trim((string) ($a['frekuensi_posyandu'] ?? '')),
                'ikut_bkb' => $this->boolAtauNull($a['ikut_bkb'] ?? null),
                'punya_tabungan' => $this->boolAtauNull($a['punya_tabungan'] ?? null),
                'ikut_kelompok_belajar' => $this->boolAtauNull($a['ikut_kelompok_belajar'] ?? null),
                'jenis_kelompok_belajar' => trim((string) ($a['jenis_kelompok_belajar'] ?? '')),
                'ikut_paud' => $this->boolAtauNull($a['ikut_paud'] ?? null),
                'ikut_koperasi' => $this->boolAtauNull($a['ikut_koperasi'] ?? null),
                'jenis_koperasi' => trim((string) ($a['jenis_koperasi'] ?? '')),
                'ikut_pangan' => $this->boolAtauNull($a['ikut_pangan'] ?? null),
                'ikut_sandang' => $this->boolAtauNull($a['ikut_sandang'] ?? null),
                'ikut_perencanaan_sehat' => $this->boolAtauNull($a['ikut_perencanaan_sehat'] ?? null),
                'kegiatan' => [],
            ];
            foreach (Anggota::KEGIATAN as $namaKegiatan) {
                $keg = $a['kegiatan'][$namaKegiatan] ?? [];
                $baris['kegiatan'][$namaKegiatan] = [
                    'ikut' => $this->boolBiasa($keg['ikut'] ?? null) ? 1 : 0,
                    'keterangan' => trim((string) ($keg['keterangan'] ?? '')),
                ];
            }
            $form['anggota'][] = $baris;
        }

        foreach (['hatinya', 'industri'] as $kunci) {
            foreach (($input[$kunci] ?? []) as $h) {
                if (! is_array($h)) {
                    continue;
                }
                if (trim((string) ($h['kategori'] ?? '')) === '' && trim((string) ($h['komoditi'] ?? '')) === '') {
                    continue;
                }
                $form[$kunci][] = [
                    'kategori' => trim((string) ($h['kategori'] ?? '')),
                    'komoditi' => trim((string) ($h['komoditi'] ?? '')),
                    'jumlah' => trim((string) ($h['jumlah'] ?? '')),
                ];
            }
        }

        foreach (($input['peristiwa'] ?? []) as $p) {
            if (! is_array($p)) {
                continue;
            }
            $tanggal = $this->gabungTanggal($p['tanggal'] ?? null);
            $jenis = (string) ($p['jenis'] ?? '');
            if ($tanggal === null || ! array_key_exists($jenis, Peristiwa::JENIS)) {
                continue;
            }
            $form['peristiwa'][] = [
                'anggota_indeks' => isset($p['anggota_indeks']) && $p['anggota_indeks'] !== '' ? (int) $p['anggota_indeks'] : null,
                'jenis' => $jenis,
                'tanggal' => $tanggal,
                'nama_bayi' => trim((string) ($p['nama_bayi'] ?? '')),
                'jenis_kelamin_bayi' => in_array($p['jenis_kelamin_bayi'] ?? '', ['L', 'P'], true) ? $p['jenis_kelamin_bayi'] : null,
                'akte_kelahiran' => $this->boolAtauNull($p['akte_kelahiran'] ?? null),
                'nama_meninggal' => trim((string) ($p['nama_meninggal'] ?? '')),
                'status_meninggal' => trim((string) ($p['status_meninggal'] ?? '')),
                'jenis_kelamin_meninggal' => in_array($p['jenis_kelamin_meninggal'] ?? '', ['L', 'P'], true) ? $p['jenis_kelamin_meninggal'] : null,
                'sebab_meninggal' => trim((string) ($p['sebab_meninggal'] ?? '')),
                'keterangan' => trim((string) ($p['keterangan'] ?? '')),
            ];
        }

        return $form;
    }

    private function normalisasiDanValidasi(Request $request): array
    {
        $form = $this->normalisasi($request->all());
        $boleh = $this->dasawismaYangBoleh($request);
        $salah = [];

        if (! $form['keluarga']['dasawisma_id'] || ! in_array($form['keluarga']['dasawisma_id'], $boleh, true)) {
            $salah['keluarga.dasawisma_id'] = 'Kelompok Dasawisma belum dipilih, atau kelompok itu bukan tanggung jawab akun Anda.';
        }
        if ($form['keluarga']['nama_kepala'] === '') {
            $salah['keluarga.nama_kepala'] = 'Nama kepala keluarga belum diisi.';
        }
        $noKk = $form['keluarga']['no_kk'];
        if ($noKk !== '' && ! preg_match('/^\d{16}$/', $noKk)) {
            $salah['keluarga.no_kk'] = 'Nomor KK baru terisi '.strlen($noKk).' angka, seharusnya 16 angka.';
        }
        if (count($form['anggota']) === 0) {
            $salah['anggota'] = 'Belum ada anggota keluarga yang diisi. Isi sedikitnya nama kepala keluarga pada Bagian B.';
        }
        foreach ($form['anggota'] as $i => $a) {
            if ($a['nik'] !== '' && ! preg_match('/^\d{16}$/', $a['nik'])) {
                $salah["anggota.{$i}.nik"] = 'NIK '.$a['nama'].' baru terisi '.strlen($a['nik']).' angka, seharusnya 16 angka.';
            }
            if ($a['tanggal_lahir'] === '') {
                $salah["anggota.{$i}.tanggal_lahir"] = 'Tanggal lahir '.$a['nama'].' belum diisi lengkap. Tanggal lahir diperlukan untuk menghitung balita, WUS, dan lansia pada rekap.';
            }
        }
        if ($salah) {
            throw ValidationException::withMessages($salah);
        }

        // Bentuk siap simpan: string kosong menjadi null pada kolom yang boleh kosong.
        $keluarga = collect($form['keluarga'])->map(fn ($v) => $v === '' ? null : $v)->all();
        $keluarga['status_data'] = 'TERDATA';

        return ['keluarga' => $keluarga, 'form' => $form];
    }

    private function simpanAnak(Keluarga $keluarga, array $data): void
    {
        $form = $data['form'];
        $anggotaTersimpan = [];
        foreach ($form['anggota'] as $i => $a) {
            $kegiatan = $a['kegiatan'];
            unset($a['kegiatan']);
            $a = collect($a)->map(fn ($v) => $v === '' ? null : $v)->all();
            $a['keluarga_id'] = $keluarga->id;
            $a['urutan'] = $i;
            $anggota = Anggota::create($a);
            $anggotaTersimpan[$i] = $anggota;
            foreach ($kegiatan as $namaKegiatan => $keg) {
                KegiatanAnggota::create([
                    'anggota_id' => $anggota->id,
                    'kegiatan' => $namaKegiatan,
                    'ikut' => (bool) $keg['ikut'],
                    'keterangan' => $keg['keterangan'] !== '' ? $keg['keterangan'] : null,
                ]);
            }
        }
        foreach ($form['hatinya'] as $h) {
            HatinyaPkk::create([
                'keluarga_id' => $keluarga->id,
                'kategori' => $h['kategori'],
                'komoditi' => $h['komoditi'],
                'jumlah' => $h['jumlah'] !== '' ? $h['jumlah'] : null,
            ]);
        }
        foreach ($form['industri'] as $h) {
            IndustriRumahTangga::create([
                'keluarga_id' => $keluarga->id,
                'kategori' => $h['kategori'],
                'komoditi' => $h['komoditi'],
                'jumlah' => $h['jumlah'] !== '' ? $h['jumlah'] : null,
            ]);
        }
        foreach ($form['peristiwa'] as $p) {
            $indeks = $p['anggota_indeks'];
            unset($p['anggota_indeks']);
            $p = collect($p)->map(fn ($v) => $v === '' ? null : $v)->all();
            $p['keluarga_id'] = $keluarga->id;
            $p['anggota_id'] = $indeks !== null && isset($anggotaTersimpan[$indeks]) ? $anggotaTersimpan[$indeks]->id : null;
            Peristiwa::create($p);
        }
    }
}
