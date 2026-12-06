<?php

namespace App\Http\Controllers;

use App\Models\Keluarga;
use App\Models\Peristiwa;
use App\Models\Wilayah;
use Illuminate\Http\Request;

/**
 * Catat Peristiwa bukan formulir tersendiri. Halaman ini adalah jalan pintas:
 * memilih keluarga akan membuka Formulir Pendataan Terpadu keluarga itu
 * langsung pada Bagian H, tempat peristiwa dicatat.
 */
class PeristiwaController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = $request->user();
        $ids = $pengguna->adalahKader()
            ? ($pengguna->dasawisma_id ? [$pengguna->dasawisma_id] : [])
            : Wilayah::where('tingkat', 'DASAWISMA')->pluck('id')->all();

        $peristiwa = Peristiwa::with(['keluarga.dasawisma', 'anggota'])
            ->whereHas('keluarga', fn ($q) => $q->whereIn('dasawisma_id', $ids))
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(25);

        $cari = trim((string) $request->query('cari', ''));
        $keluarga = Keluarga::whereIn('dasawisma_id', $ids)
            ->where('status_data', 'TERDATA')
            ->when($cari !== '', fn ($q) => $q->where('nama_kepala', 'like', "%{$cari}%"))
            ->orderBy('nama_kepala')->limit(25)->get();

        return view('peristiwa.index', compact('peristiwa', 'keluarga', 'cari'));
    }
}
