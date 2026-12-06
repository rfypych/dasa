<?php

namespace App\Http\Controllers;

use App\Models\Keluarga;
use App\Models\Riwayat;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WilayahController extends Controller
{
    public function index()
    {
        $semua = Wilayah::with('induk')->orderBy('tingkat')->orderBy('nama')->get();
        $indukUntuk = [
            'DUSUN' => Wilayah::where('tingkat', 'DESA')->get(),
            'RW' => Wilayah::where('tingkat', 'DUSUN')->get(),
            'RT' => Wilayah::where('tingkat', 'RW')->get(),
            'DASAWISMA' => Wilayah::where('tingkat', 'RT')->get(),
        ];
        return view('wilayah.index', compact('semua', 'indukUntuk'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tingkat' => ['required', Rule::in(['DUSUN', 'RW', 'RT', 'DASAWISMA'])],
            'nama' => ['required', 'string', 'max:100'],
            'induk_id' => ['required', 'exists:wilayah,id'],
        ], [
            'nama.required' => 'Nama wilayah belum diisi.',
            'induk_id.required' => 'Wilayah induk belum dipilih.',
        ]);

        $induk = Wilayah::findOrFail($data['induk_id']);
        $tingkatIndukYangBenar = match ($data['tingkat']) {
            'DUSUN' => 'DESA', 'RW' => 'DUSUN', 'RT' => 'RW', 'DASAWISMA' => 'RT',
        };
        if ($induk->tingkat !== $tingkatIndukYangBenar) {
            return back()->withErrors(['induk_id' => 'Wilayah induk yang dipilih tidak sesuai dengan jenjang wilayah ini.'])->withInput();
        }

        $wilayah = Wilayah::create($data);
        Riwayat::catat('Tambah wilayah', 'wilayah', $wilayah->id, $wilayah->namaLengkap());
        return back()->with('berhasil', 'Wilayah ' . $wilayah->namaLengkap() . ' sudah ditambahkan.');
    }

    public function update(Request $request, Wilayah $wilayah)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
        ], ['nama.required' => 'Nama wilayah belum diisi.']);
        $wilayah->update($data);
        Riwayat::catat('Ubah nama wilayah', 'wilayah', $wilayah->id, $wilayah->namaLengkap());
        return back()->with('berhasil', 'Nama wilayah sudah diubah menjadi ' . $wilayah->namaLengkap() . '.');
    }

    public function destroy(Wilayah $wilayah)
    {
        if ($wilayah->tingkat === 'DESA') {
            return back()->with('gagal', 'Baris desa tidak dapat dihapus.');
        }
        if ($wilayah->anak()->exists()) {
            return back()->with('gagal', 'Wilayah ini masih memiliki wilayah di bawahnya, jadi belum dapat dihapus. Hapus atau pindahkan wilayah di bawahnya terlebih dahulu.');
        }
        if (Keluarga::where('dasawisma_id', $wilayah->id)->exists()
            || User::where('dasawisma_id', $wilayah->id)->exists()) {
            return back()->with('gagal', 'Wilayah ini masih dipakai oleh data keluarga atau akun pengguna, jadi tidak dapat dihapus.');
        }
        $nama = $wilayah->namaLengkap();
        $wilayah->delete();
        Riwayat::catat('Hapus wilayah', 'wilayah', null, $nama);
        return back()->with('berhasil', 'Wilayah ' . $nama . ' sudah dihapus.');
    }
}
