@php
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament::section
    :icon="Heroicon::OutlinedMap"
    heading="Bagan Struktur Wilayah"
    description="Pohon wilayah dari Desa sampai Dasawisma. Setiap baris memperlihatkan jumlah turunan dan keluarga yang terdata."
>
    <x-slot name="afterHeader">
        <x-filament::badge color="gray">{{ $jumlah }} wilayah</x-filament::badge>

        @unless ($bolehSusun)
            <x-filament::badge color="warning">Hanya baca</x-filament::badge>
        @endunless
    </x-slot>

    @if ($akar->isEmpty())
        <div class="pohon-kosong">
            <p><strong>Belum ada wilayah.</strong> Mulai dari desa, lalu tambahkan Dusun, RW, RT, dan kelompok Dasawisma.</p>

            @if ($bolehSusun)
                <x-filament::button
                    tag="a"
                    :href="\App\Filament\Resources\Wilayahs\WilayahResource::getUrl('create')"
                    size="sm"
                >
                    Buat wilayah
                </x-filament::button>
            @endif
        </div>
    @else
        <div class="pohon-bingkai" x-data="{ semuaTerbuka: false }">
            <div class="pohon-alat">
                <p class="pohon-petunjuk">
                    @if ($bolehSusun)
                        Urutan jenjang: Desa &rarr; Dusun &rarr; RW &rarr; RT &rarr; Dasawisma.
                        Tekan <strong>+ Tambah bawahan</strong> pada baris induk untuk menambah cabang.
                    @else
                        Buka cabang untuk memeriksa kelengkapan data di wilayah tanggung jawab Anda.
                        Perubahan susunan hanya dapat dilakukan Admin Desa.
                    @endif
                </p>

                <button
                    type="button"
                    class="pohon-tombol-semua"
                    x-on:click="
                        semuaTerbuka = ! semuaTerbuka;
                        $el.closest('.pohon-bingkai').querySelectorAll('details').forEach((d) => d.open = semuaTerbuka);
                    "
                >
                    <span x-text="semuaTerbuka ? 'Tutup semua' : 'Buka semua'">Buka semua</span>
                </button>
            </div>

            <div class="pohon-wilayah" aria-label="Bagan struktur wilayah">
                @foreach ($akar as $node)
                    @include('filament.wilayah.node', [
                        'node' => $node,
                        'kedalaman' => 0,
                    ])
                @endforeach
            </div>
        </div>
    @endif
</x-filament::section>
