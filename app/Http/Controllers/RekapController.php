<?php

namespace App\Http\Controllers;

use App\Models\Wilayah;
use App\Services\RekapService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RekapController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = $request->user();
        $semuaWilayah = Wilayah::orderBy('tingkat')->orderBy('nama')->get();

        if ($pengguna->adalahKader()) {
            $pilihan = $semuaWilayah->where('id', $pengguna->dasawisma_id)->values();
        } else {
            $pilihan = $semuaWilayah;
        }

        $wilayah = null;
        $acuan = now();
        if ($request->filled('wilayah_id')) {
            $wilayah = $semuaWilayah->firstWhere('id', (int) $request->query('wilayah_id'));
            if ($pengguna->adalahKader() && $wilayah && $wilayah->id !== $pengguna->dasawisma_id) {
                $wilayah = null;
            }
        }
        if ($request->filled('tanggal')) {
            try {
                $acuan = Carbon::parse($request->query('tanggal'));
            } catch (\Throwable) {
                $acuan = now();
            }
        }

        $ringkasan = null;
        $perAnak = [];
        $barisBumil = [];
        if ($wilayah) {
            $layanan = RekapService::untukTanggal($acuan);
            $ringkasan = $layanan->ringkasanWilayah($wilayah);
            foreach ($wilayah->anak as $anak) {
                $perAnak[] = ['wilayah' => $anak, 'ringkasan' => $layanan->ringkasanWilayah($anak)];
            }
            $barisBumil = $layanan->barisBumil($wilayah->idDasawismaDiBawahnya());
        }

        return view('rekap.index', [
            'pilihan' => $pilihan,
            'wilayah' => $wilayah,
            'tanggal' => $acuan->toDateString(),
            'ringkasan' => $ringkasan,
            'perAnak' => $perAnak,
            'barisBumil' => $barisBumil,
        ]);
    }
}
