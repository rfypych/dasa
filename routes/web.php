<?php

use Illuminate\Support\Facades\Route;

/*
 * Aplikasi hanya punya satu antarmuka: panel Filament di /admin.
 * Alamat lama diarahkan ke sana agar tautan atau penanda lama tidak
 * menampilkan UI Blade yang sudah tidak dipakai.
 */
Route::redirect('/', '/admin');
Route::redirect('/masuk', '/admin/login');
Route::redirect('/beranda', '/admin');
