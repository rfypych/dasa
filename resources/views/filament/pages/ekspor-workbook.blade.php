<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Apa yang dihasilkan?</x-slot>

        <div class="prosa-dasawisma">
            <p>
                Berkas yang diunduh adalah salinan templat resmi <strong>31 sheet</strong> yang sudah terisi
                data kelompok Dasawisma terpilih. Templat asli tidak pernah diubah, dan sheet
                <em>cara pengisian</em> disalin apa adanya.
            </p>

            <ul>
                <li>Enam lembar formulir berisi <strong>satu keluarga</strong>; rekap memuat seluruh kelompok dan jenjang di atasnya.</li>
                <li>Keluarga untuk lembar formulir dipilih saat mengunduh. Bila dikosongkan, dipakai keluarga terdata pertama menurut abjad.</li>
                <li>Angka balita, wanita usia subur, lanjut usia, dan ibu hamil dihitung menurut tanggal acuan.</li>
                <li>Baris JUMLAH pada templat selalu berisi total seluruh cakupan, bukan hanya baris yang tampil.</li>
            </ul>
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Kelompok Dasawisma yang tersedia</x-slot>

        @php($daftar = $this->getDaftarDasawisma())

        @if ($daftar->isEmpty())
            <p>Belum ada kelompok Dasawisma. Tambahkan wilayah terlebih dahulu di halaman Wilayah.</p>
        @else
            <div class="gulir-samping">
                <table class="tabel-dasawisma">
                    <thead>
                        <tr>
                            <th class="nama-wilayah">Nama lengkap wilayah</th>
                            <th class="angka">Keluarga terdata</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $wilayah)
                            <tr>
                                <td class="nama-wilayah">{{ $wilayah->namaLengkap() }}</td>
                                <td class="angka">
                                    {{ $wilayah->keluarga()->where('status_data', 'TERDATA')->count() }} keluarga
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <p class="catatan-bawah">
            Tekan tombol <strong>Unduh workbook</strong> di atas, lalu pilih kelompok Dasawisma
            dan tanggal acuan rekap.
        </p>
    </x-filament::section>
</x-filament-panels::page>
