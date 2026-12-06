<?php

/*
|--------------------------------------------------------------------------
| Pesan validasi
|--------------------------------------------------------------------------
|
| Pesan di bawah dipakai Laravel ketika aturan validasi gagal. Semuanya
| ditulis dalam bahasa Indonesia karena pengguna aplikasi adalah kader PKK,
| bukan pengembang. Nama medan yang muncul di tengah kalimat diatur pada
| berkas attributes.php.
|
*/

return [

    'accepted' => ':attribute harus disetujui.',
    'accepted_if' => ':attribute harus disetujui bila :other bernilai :value.',
    'active_url' => ':attribute bukan alamat situs yang sah.',
    'after' => ':attribute harus tanggal sesudah :date.',
    'after_or_equal' => ':attribute harus tanggal :date atau sesudahnya.',
    'alpha' => ':attribute hanya boleh berisi huruf.',
    'alpha_dash' => ':attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
    'alpha_num' => ':attribute hanya boleh berisi huruf dan angka.',
    'array' => ':attribute harus berupa daftar.',
    'before' => ':attribute harus tanggal sebelum :date.',
    'before_or_equal' => ':attribute harus tanggal :date atau sebelumnya.',
    'between' => [
        'array' => ':attribute harus berisi antara :min sampai :max pilihan.',
        'file' => 'Ukuran :attribute harus antara :min sampai :max kilobyte.',
        'numeric' => ':attribute harus bernilai antara :min sampai :max.',
        'string' => ':attribute harus terdiri dari :min sampai :max huruf.',
    ],
    'boolean' => ':attribute harus bernilai ya atau tidak.',
    'confirmed' => 'Isian :attribute dan ulangannya tidak sama.',
    'current_password' => 'Kata sandi yang dimasukkan keliru.',
    'date' => ':attribute bukan tanggal yang sah.',
    'date_equals' => ':attribute harus tanggal :date.',
    'date_format' => ':attribute harus mengikuti bentuk :format.',
    'decimal' => ':attribute harus mempunyai :decimal angka di belakang koma.',
    'different' => ':attribute dan :other harus berbeda.',
    'digits' => ':attribute harus terdiri dari :digits angka.',
    'digits_between' => ':attribute harus terdiri dari :min sampai :max angka.',
    'email' => ':attribute harus berupa alamat surel yang sah.',
    'ends_with' => ':attribute harus diakhiri salah satu dari: :values.',
    'exists' => ':attribute yang dipilih tidak ada di dalam data.',
    'file' => ':attribute harus berupa berkas.',
    'filled' => ':attribute tidak boleh kosong.',
    'gt' => [
        'array' => ':attribute harus berisi lebih dari :value pilihan.',
        'file' => 'Ukuran :attribute harus lebih dari :value kilobyte.',
        'numeric' => ':attribute harus lebih besar dari :value.',
        'string' => ':attribute harus lebih dari :value huruf.',
    ],
    'gte' => [
        'array' => ':attribute harus berisi :value pilihan atau lebih.',
        'file' => 'Ukuran :attribute harus :value kilobyte atau lebih.',
        'numeric' => ':attribute harus :value atau lebih besar.',
        'string' => ':attribute harus :value huruf atau lebih.',
    ],
    'image' => ':attribute harus berupa gambar.',
    'in' => ':attribute yang dipilih tidak sah.',
    'integer' => ':attribute harus berupa angka bulat.',
    'lt' => [
        'array' => ':attribute harus berisi kurang dari :value pilihan.',
        'file' => 'Ukuran :attribute harus kurang dari :value kilobyte.',
        'numeric' => ':attribute harus kurang dari :value.',
        'string' => ':attribute harus kurang dari :value huruf.',
    ],
    'lte' => [
        'array' => ':attribute tidak boleh berisi lebih dari :value pilihan.',
        'file' => 'Ukuran :attribute harus :value kilobyte atau kurang.',
        'numeric' => ':attribute harus :value atau kurang.',
        'string' => ':attribute harus :value huruf atau kurang.',
    ],
    'max' => [
        'array' => ':attribute tidak boleh berisi lebih dari :max pilihan.',
        'file' => 'Ukuran :attribute tidak boleh lebih dari :max kilobyte.',
        'numeric' => ':attribute tidak boleh lebih dari :max.',
        'string' => ':attribute tidak boleh lebih dari :max huruf.',
    ],
    'mimes' => ':attribute harus berupa berkas berjenis: :values.',
    'mimetypes' => ':attribute harus berupa berkas berjenis: :values.',
    'min' => [
        'array' => ':attribute harus berisi sedikitnya :min pilihan.',
        'file' => 'Ukuran :attribute harus sedikitnya :min kilobyte.',
        'numeric' => ':attribute harus sedikitnya :min.',
        'string' => ':attribute harus sedikitnya :min huruf.',
    ],
    'not_in' => ':attribute yang dipilih tidak sah.',
    'not_regex' => 'Bentuk :attribute tidak sah.',
    'numeric' => ':attribute harus berupa angka.',
    'present' => ':attribute harus ada.',
    'prohibited' => ':attribute tidak boleh diisi.',
    'regex' => 'Bentuk :attribute tidak sah.',
    'required' => ':attribute belum diisi.',
    'required_if' => ':attribute belum diisi.',
    'required_unless' => ':attribute belum diisi.',
    'required_with' => ':attribute belum diisi.',
    'required_with_all' => ':attribute belum diisi.',
    'required_without' => ':attribute belum diisi.',
    'required_without_all' => ':attribute belum diisi.',
    'same' => ':attribute dan :other harus sama.',
    'size' => [
        'array' => ':attribute harus berisi :size pilihan.',
        'file' => 'Ukuran :attribute harus :size kilobyte.',
        'numeric' => ':attribute harus bernilai :size.',
        'string' => ':attribute harus terdiri dari :size huruf.',
    ],
    'starts_with' => ':attribute harus dimulai salah satu dari: :values.',
    'string' => ':attribute harus berupa tulisan.',
    'unique' => ':attribute ini sudah dipakai.',
    'uploaded' => ':attribute gagal diunggah. Periksa kembali berkasnya.',
    'url' => ':attribute bukan alamat situs yang sah.',
    'uuid' => ':attribute bukan kode pengenal yang sah.',

    /*
    |--------------------------------------------------------------------------
    | Pesan khusus
    |--------------------------------------------------------------------------
    */

    'custom' => [],

    /*
    |--------------------------------------------------------------------------
    | Nama medan
    |--------------------------------------------------------------------------
    |
    | Nama medan yang dipakai di dalam kalimat pesan diatur pada attributes.php.
    |
    */

    'attributes' => [],

];
