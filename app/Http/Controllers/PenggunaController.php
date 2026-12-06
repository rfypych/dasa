<?php

namespace App\Http\Controllers;

use App\Models\Riwayat;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    public function index()
    {
        $pengguna = User::with('dasawisma')->orderBy('peran')->orderBy('name')->get();
        $dasawisma = Wilayah::where('tingkat', 'DASAWISMA')->get();
        return view('pengguna.index', compact('pengguna', 'dasawisma'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'peran' => ['required', Rule::in(array_keys(User::PERAN))],
            'dasawisma_id' => ['nullable', 'exists:wilayah,id'],
        ], [
            'name.required' => 'Nama lengkap belum diisi.',
            'username.required' => 'Nama pengguna belum diisi.',
            'username.unique' => 'Nama pengguna ini sudah dipakai akun lain. Pilih nama pengguna yang berbeda.',
            'password.required' => 'Kata sandi belum diisi.',
            'password.min' => 'Kata sandi terlalu pendek. Isi sedikitnya 6 huruf atau angka.',
        ]);

        if ($data['peran'] === 'KADER' && empty($data['dasawisma_id'])) {
            return back()->withErrors(['dasawisma_id' => 'Akun kader wajib memilih kelompok Dasawisma yang menjadi tanggung jawabnya.'])->withInput();
        }
        if ($data['peran'] !== 'KADER') {
            $data['dasawisma_id'] = null;
        }
        $data['password'] = Hash::make($data['password']);

        $pengguna = User::create($data);
        Riwayat::catat('Tambah pengguna', 'pengguna', $pengguna->id, $pengguna->username . ' (' . $pengguna->peran . ')');
        return back()->with('berhasil', 'Akun untuk ' . $pengguna->name . ' sudah dibuat dengan nama pengguna ' . $pengguna->username . '.');
    }

    public function update(Request $request, User $pengguna)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'peran' => ['required', Rule::in(array_keys(User::PERAN))],
            'dasawisma_id' => ['nullable', 'exists:wilayah,id'],
            'password_baru' => ['nullable', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap belum diisi.',
            'password_baru.min' => 'Kata sandi baru terlalu pendek. Isi sedikitnya 6 huruf atau angka.',
        ]);

        if ($data['peran'] === 'KADER' && empty($data['dasawisma_id'])) {
            return back()->withErrors(['dasawisma_id' => 'Akun kader wajib memilih kelompok Dasawisma yang menjadi tanggung jawabnya.'])->withInput();
        }
        if ($data['peran'] !== 'KADER') {
            $data['dasawisma_id'] = null;
        }
        $pengguna->fill([
            'name' => $data['name'],
            'peran' => $data['peran'],
            'dasawisma_id' => $data['dasawisma_id'],
        ]);
        if (!empty($data['password_baru'])) {
            $pengguna->password = Hash::make($data['password_baru']);
        }
        $pengguna->save();
        Riwayat::catat('Ubah pengguna', 'pengguna', $pengguna->id, $pengguna->username);
        return back()->with('berhasil', 'Akun ' . $pengguna->name . ' sudah diubah.');
    }

    public function destroy(Request $request, User $pengguna)
    {
        if ($pengguna->id === $request->user()->id) {
            return back()->with('gagal', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        $nama = $pengguna->name;
        $pengguna->delete();
        Riwayat::catat('Hapus pengguna', 'pengguna', null, $nama);
        return back()->with('berhasil', 'Akun ' . $nama . ' sudah dihapus.');
    }
}
