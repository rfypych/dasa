<x-filament-panels::page>
    @php($otomatis = $this->daftarCadanganOtomatis())

    <x-filament::section>
        <x-slot name="heading">Cadangan otomatis</x-slot>
        <x-slot name="description">
            Dibuat penjadwal server setiap malam pukul 23.30 dan disimpan 14 hari terakhir.
            Hasilnya sama dengan tombol <strong>Unduh cadangan</strong>, jadi bisa langsung dipulihkan dari halaman ini.
        </x-slot>

        @if ($otomatis === [])
            <p>
                Belum ada cadangan otomatis. Minta pengelola server memastikan penjadwal aktif,
                atau unduh cadangan manual lewat tombol di kanan atas.
            </p>
        @else
            <div class="gulir-samping">
                <table class="tabel-sederhana tabel-cadangan">
                    <thead>
                        <tr>
                            <th>Waktu dibuat</th>
                            <th>Ukuran</th>
                            <th>Berkas</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($otomatis as $berkas)
                            <tr>
                                <td class="ringkas" data-label="Waktu">{{ $berkas['waktu'] }}</td>
                                <td class="ringkas" data-label="Ukuran">{{ $berkas['ukuran'] }}</td>
                                <td class="berkas" data-label="Berkas">{{ $berkas['nama'] }}</td>
                                <td class="tindakan" data-label="Tindakan">
                                    <x-filament::button
                                        size="sm"
                                        color="gray"
                                        wire:click="unduhBerkasOtomatis('{{ $berkas['nama'] }}')"
                                        wire:loading.attr="disabled"
                                    >
                                        Unduh
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Apa isi berkas cadangan?</x-slot>

        <div class="prosa-dasawisma">
            <p>
                Berkas cadangan adalah satu berkas <strong>.sql</strong> berisi perintah
                <em>hapus lalu isi ulang</em> untuk seluruh tabel data: wilayah, periode, pengaturan desa,
                keluarga, anggota, peristiwa, Hatinya PKK, industri rumah tangga, dan kegiatan warga.
            </p>

            <ul>
                <li>Akun pengguna tidak ikut, sehingga pemulihan tidak pernah mengunci Admin Desa dari aplikasi.</li>
                <li>Riwayat perubahan dan draf formulir juga tidak ikut karena terikat pada akun pengguna.</li>
                <li>Berkas dapat diimpor lewat phpMyAdmin bila aplikasi tidak dapat dibuka.</li>
                <li>Isi berkas dilindungi sidik jari SHA-256, jadi berkas yang rusak atau diubah akan ditolak saat dipulihkan.</li>
            </ul>
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Cara memakai</x-slot>

        <div class="prosa-dasawisma">
            <ol>
                <li>Tekan <strong>Unduh cadangan</strong> di kanan atas, lalu simpan berkasnya di dua tempat berbeda.</li>
                <li>Bila data perlu dikembalikan, tekan <strong>Pulihkan dari cadangan</strong> dan pilih berkas .sql tersebut.</li>
                <li>Pemulihan berjalan dalam satu transaksi: bila gagal di tengah jalan, data lama tetap utuh.</li>
            </ol>
        </div>

        <p class="catatan-bawah">
            Lakukan pencadangan secara berkala, misalnya setiap akhir bulan setelah rekap ditutup.
            Berkas cadangan memuat data pribadi warga, jadi jangan dibagikan lewat pesan umum.
        </p>
    </x-filament::section>
</x-filament-panels::page>
