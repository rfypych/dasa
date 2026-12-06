@php
    use Filament\Support\Icons\Heroicon;
@endphp

<div class="tampilan-baris" data-hint-target="wilayah-mode-toggle">
    <div class="tampilan-segmen" role="group" aria-label="Cara menampilkan wilayah">
        <button
            type="button"
            class="tampilan-tombol @if ($tampilan === 'bagan') tampilan-tombol--aktif @endif"
            wire:click="tampilkanBagan"
            wire:loading.attr="disabled"
            wire:target="tampilkanBagan"
            aria-pressed="{{ $tampilan === 'bagan' ? 'true' : 'false' }}"
        >
            <x-filament::icon :icon="Heroicon::OutlinedMap" class="tampilan-ikon" />
            <span>Bagan Struktur</span>
        </button>

        <button
            type="button"
            class="tampilan-tombol @if ($tampilan === 'daftar') tampilan-tombol--aktif @endif"
            wire:click="tampilkanDaftar"
            wire:loading.attr="disabled"
            wire:target="tampilkanDaftar"
            aria-pressed="{{ $tampilan === 'daftar' ? 'true' : 'false' }}"
        >
            <x-filament::icon :icon="Heroicon::OutlinedListBullet" class="tampilan-ikon" />
            <span>Daftar</span>
        </button>
    </div>

    <div class="tampilan-wisma-note">
        <x-wisma ukuran="34" keadaan="peek" />

        <p class="tampilan-keterangan">
            @if ($tampilan === 'bagan')
                <strong>Mode Bagan:</strong> cari langsung di pohon, atau nyalakan
                <strong>Hanya yang belum lengkap</strong> untuk melihat cabang bertanda kuning.
            @elseif ($bolehSusun)
                <strong>Mode Daftar:</strong> cari cepat, saring satu jenjang, atau tekan
                <strong>+ Bawahan</strong> dan <strong>Ubah</strong> langsung pada baris.
            @else
                <strong>Mode Daftar (hanya baca):</strong> cari nama wilayah atau saring satu jenjang
                dalam lingkup binaan Anda.
            @endif
        </p>
    </div>
</div>
