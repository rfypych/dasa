<?php

namespace App\Http\Controllers;

use App\Models\Keluarga;
use App\Models\Peristiwa;
use App\Models\Wilayah;
use App\Services\RekapService;
use Illuminate\Http\Request;

class BerandaController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = $request->user();

        if ($pengguna->adalahKader()) {
            $ids = $pengguna->dasawisma_id ? [$pengguna->dasawisma_id] : [];
            $jumlahKeluarga = Keluarga::whereIn('dasawisma_id', $ids)->where('status_data', 'TERDATA')->count();
            $ringkasan = RekapService::untukTanggal()->ringkasanDasawisma($ids);
            $peristiwaTerakhir = Peristiwa::with(['keluarga', 'anggota'])
                ->whereHas('keluarga', fn ($q) => $q->whereIn('dasawisma_id', $ids))
                ->orderByDesc('tanggal')->orderByDesc('id')->limit(8)->get();

            return view('beranda', compact('jumlahKeluarga', 'ringkasan', 'peristiwaTerakhir'));
        }

        $desa = Wilayah::where('tingkat', 'DESA')->first();
        $ringkasan = $desa ? RekapService::untukTanggal()->ringkasanWilayah($desa) : null;
        $jumlahDasawisma = Wilayah::where('tingkat', 'DASAWISMA')->count();
        $jumlahKeluarga = Keluarga::where('status_data', 'TERDATA')->count();
        $peristiwaTerakhir = Peristiwa::with(['keluarga', 'anggota'])
            ->orderByDesc('tanggal')->orderByDesc('id')->limit(8)->get();

        return view('beranda', compact('ringkasan', 'jumlahDasawisma', 'jumlahKeluarga', 'peristiwaTerakhir', 'desa'));
    }
}
