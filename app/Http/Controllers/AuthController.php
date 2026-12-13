<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function formulirMasuk()
    {
        if (Auth::check()) {
            return redirect()->route('beranda');
        }

        return view('auth.masuk');
    }

    public function masuk(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Nama pengguna belum diisi.',
            'password.required' => 'Kata sandi belum diisi.',
        ]);

        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password']], $request->boolean('ingat'))) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Nama pengguna atau kata sandi salah. Periksa kembali ketikan Anda, atau minta Admin Desa memeriksa akun Anda.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('beranda'));
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('masuk');
    }
}
