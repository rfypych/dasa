<?php

namespace App\Http\Controllers;

use App\Models\Riwayat;
use App\Models\Wilayah;
use App\Services\EksporWorkbookService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class EksporController extends Controller
{
    public function index()
    {
        // Workbook resmi adalah buku satu kelompok Dasawisma beserta rollup
        // jenjang di atasnya, jadi pilihan unduhan adalah kelompok Dasawisma.
        $pilihan = Wilayah::where('tingkat', 'DASAWISMA')->orderBy('nama')->get();
        return view('ekspor.index', compact('pilihan'));
    }

    public function unduh(Request $request, EksporWorkbookService $layanan)
    {
        $data = $request->validate([
            'wilayah_id' => ['required', 'exists:wilayah,id'],
            'tanggal' => ['nullable', 'date'],
        ], ['wilayah_id.required' => 'Kelompok Dasawisma yang akan diunduh belum dipilih.']);

        $wilayah = Wilayah::findOrFail($data['wilayah_id']);
        if ($wilayah->tingkat !== 'DASAWISMA') {
            return back()->with('gagal', 'Workbook resmi disusun per kelompok Dasawisma. Pilih salah satu kelompok Dasawisma.');
        }
        $acuan = !empty($data['tanggal']) ? Carbon::parse($data['tanggal']) : now();

        $berkas = $layanan->buatWorkbook($wilayah, $acuan);
        Riwayat::catat('Unduh workbook Excel', 'ekspor', $wilayah->id, $wilayah->namaLengkap() . ' per ' . $acuan->format('d-m-Y'));

        return response()->download($berkas, 'workbook-dasawisma-' . $wilayah->nama . '-' . $acuan->format('Y-m-d') . '.xlsx')
            ->deleteFileAfterSend(true);
    }

    /** Workbook yang sheet formulirnya terisi keluarga tertentu. */
    public function unduhKeluarga(Request $request, \App\Models\Keluarga $keluarga, EksporWorkbookService $layanan)
    {
        $pengguna = $request->user();
        if ($pengguna->adalahKader() && $keluarga->dasawisma_id !== $pengguna->dasawisma_id) {
            abort(403, 'Keluarga ini berada di kelompok Dasawisma lain.');
        }
        $acuan = now();
        $berkas = $layanan->buatWorkbook($keluarga->dasawisma, $acuan, $keluarga);
        Riwayat::catat('Unduh workbook keluarga', 'keluarga', $keluarga->id, $keluarga->nama_kepala);

        return response()->download($berkas, 'workbook-keluarga-' . $keluarga->nama_kepala . '-' . $acuan->format('Y-m-d') . '.xlsx')
            ->deleteFileAfterSend(true);
    }
}
