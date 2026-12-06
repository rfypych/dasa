@php
    use Filament\Support\Icons\Heroicon;

    $persen = $jumlah > 0 ? (int) round(($selesai / $jumlah) * 100) : 0;
    $semuaSelesai = $selesai === $jumlah;
@endphp

<x-filament-widgets::widget>
<div class="persiapan-ctn persiapan-desa" data-hint-target="dasbor-persiapan">
@if (! $disembunyikan)
    <x-filament::section
        :description="$semuaSelesai
            ? 'Empat langkah awal sudah lengkap. Aplikasi siap dipakai untuk pendataan dan laporan.'
            : 'Selesaikan empat langkah ini sebelum petugas mulai mendata. Urutannya bebas, tetapi identitas dan wilayah dibutuhkan lebih dahulu.'"
    >
        <x-slot name="heading">
            <span class="persiapan-kepala">
                <x-wisma ukuran="30" :keadaan="$semuaSelesai ? 'celebrate' : 'peek'" />
                <span>{{ $semuaSelesai ? 'Persiapan desa selesai' : 'Persiapan desa' }}</span>
            </span>
        </x-slot>
        <x-slot name="afterHeader">
            <x-filament::badge :color="$semuaSelesai ? 'success' : 'primary'">
                {{ $selesai }}/{{ $jumlah }} langkah
            </x-filament::badge>
        </x-slot>

        <div class="persiapan">
            <div
                class="persiapan-bar"
                role="progressbar"
                aria-label="Kemajuan persiapan desa"
                aria-valuemin="0"
                aria-valuemax="{{ $jumlah }}"
                aria-valuenow="{{ $selesai }}"
            >
                <span style="width: {{ $persen }}%"></span>
            </div>

            <ol class="persiapan-daftar">
                @foreach ($langkah as $nomor => $butir)
                    <li @class(['persiapan-butir', 'is-selesai' => $butir['selesai']])>
                        <span class="persiapan-ikon" aria-hidden="true">
                            @if ($butir['selesai'])
                                <x-filament::icon :icon="Heroicon::OutlinedCheck" />
                            @else
                                {{ $nomor + 1 }}
                            @endif
                        </span>

                        <span class="persiapan-teks">
                            <strong>{{ $butir['judul'] }}</strong>
                            <span>{{ $butir['teks'] }}</span>
                        </span>

                        @if ($butir['selesai'])
                            <x-filament::badge color="success" class="persiapan-lencana">Selesai</x-filament::badge>
                        @else
                            <a class="persiapan-aksi" href="{{ $butir['url'] }}">
                                Atur sekarang
                                <x-filament::icon :icon="Heroicon::OutlinedArrowRight" />
                            </a>
                        @endif
                    </li>
                @endforeach
            </ol>

            @if ($semuaSelesai)
                <div class="persiapan-tutup">
                    <x-filament::button
                        color="gray"
                        size="sm"
                        wire:click="sembunyikan"
                        wire:loading.attr="disabled"
                    >
                        Sembunyikan checklist
                    </x-filament::button>
                </div>
            @endif
        </div>
    </x-filament::section>
@endif
</div>
</x-filament-widgets::widget>
