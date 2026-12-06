<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\Periode;
use App\Models\Riwayat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengaturanController extends Controller
{
    public function index()
    {
        $identitas = [
            'nama_aplikasi' => Pengaturan::ambil('nama_aplikasi', 'Pendataan Dasawisma'),
            'nama_desa' => Pengaturan::ambil('nama_desa', ''),
            'kecamatan' => Pengaturan::ambil('kecamatan', ''),
            'kabupaten' => Pengaturan::ambil('kabupaten', ''),
            'provinsi' => Pengaturan::ambil('provinsi', ''),
            'nama_ketua_pkk' => Pengaturan::ambil('nama_ketua_pkk', ''),
            'nama_kepala_desa' => Pengaturan::ambil('nama_kepala_desa', ''),
        ];
        $periode = Periode::orderByDesc('id')->get();
        $riwayat = Riwayat::with('pengguna')->orderByDesc('id')->limit(30)->get();
        return view('pengaturan.index', compact('identitas', 'periode', 'riwayat'));
    }

    public function simpanIdentitas(Request $request)
    {
        $data = $request->validate([
            'nama_aplikasi' => ['required', 'string', 'max:100'],
            'nama_desa' => ['required', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'nama_ketua_pkk' => ['nullable', 'string', 'max:100'],
            'nama_kepala_desa' => ['nullable', 'string', 'max:100'],
        ], [
            'nama_aplikasi.required' => 'Nama aplikasi belum diisi.',
            'nama_desa.required' => 'Nama desa belum diisi.',
        ]);
        foreach ($data as $kunci => $nilai) {
            Pengaturan::simpan($kunci, $nilai);
        }
        Riwayat::catat('Ubah identitas desa', 'pengaturan');
        return back()->with('berhasil', 'Identitas desa sudah disimpan.');
    }

    public function simpanPeriode(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'nama.required' => 'Nama periode belum diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai lebih awal daripada tanggal mulai. Periksa kembali kedua tanggal itu.',
        ]);
        $periode = Periode::create($data);
        Riwayat::catat('Tambah periode', 'periode', $periode->id, $periode->nama);
        return back()->with('berhasil', 'Periode ' . $periode->nama . ' sudah ditambahkan.');
    }

    public function kunciPeriode(Periode $periode)
    {
        $periode->update(['terkunci' => true]);
        Riwayat::catat('Kunci periode', 'periode', $periode->id, $periode->nama);
        return back()->with('berhasil', 'Periode ' . $periode->nama . ' sudah dikunci. Data pada rentang tanggal periode ini tidak dapat diubah lagi.');
    }

    public function bukaPeriode(Periode $periode)
    {
        $periode->update(['terkunci' => false]);
        Riwayat::catat('Buka kunci periode', 'periode', $periode->id, $periode->nama);
        return back()->with('berhasil', 'Kunci periode ' . $periode->nama . ' sudah dibuka.');
    }

    /** Cadangan data: unduh salinan berkas basis data SQLite. */
    public function cadangan()
    {
        $berkas = database_path('database.sqlite');
        Riwayat::catat('Unduh cadangan data', 'pengaturan');
        return response()->download($berkas, 'cadangan-dasawisma-' . now()->format('Y-m-d-His') . '.sqlite');
    }

    /** Pulihkan data dari berkas cadangan yang diunggah, sesudah pemeriksaan isi berkas. */
    public function pulihkan(Request $request)
    {
        $request->validate([
            'berkas_cadangan' => ['required', 'file', 'max:102400'],
            'paham' => ['accepted'],
        ], [
            'berkas_cadangan.required' => 'Berkas cadangan belum dipilih.',
            'paham.accepted' => 'Centang dulu pernyataan paham sebelum memulihkan data.',
        ]);

        $sementara = $request->file('berkas_cadangan')->getRealPath();
        try {
            $pdo = new \PDO('sqlite:' . $sementara);
            $tabel = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name IN ('keluarga','anggota','wilayah')")
                ->fetchAll(\PDO::FETCH_COLUMN);
            if (count($tabel) < 3) {
                return back()->with('gagal', 'Berkas yang dipilih bukan cadangan aplikasi ini, karena tabel keluarga, anggota, dan wilayah tidak ditemukan di dalamnya. Data sekarang tidak berubah.');
            }
        } catch (\Throwable) {
            return back()->with('gagal', 'Berkas yang dipilih tidak dapat dibaca sebagai basis data. Data sekarang tidak berubah.');
        }

        // Simpan salinan pengaman dari basis data yang sedang berjalan sebelum menimpa.
        $pengaman = database_path('database-sebelum-pulih-' . now()->format('YmdHis') . '.sqlite');
        copy(database_path('database.sqlite'), $pengaman);
        DB::disconnect('sqlite');
        copy($sementara, database_path('database.sqlite'));
        Riwayat::catat('Pulihkan data dari cadangan', 'pengaturan');

        auth()->logout();
        return redirect()->route('masuk')->with('berhasil', 'Data sudah dipulihkan dari cadangan. Masuk kembali dengan akun Anda.');
    }
}
