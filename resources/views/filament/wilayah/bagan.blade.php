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
            <x-wisma ukuran="48" keadaan="idle" />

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
        <div
            class="pohon-bingkai"
            x-data="{
                semuaTerbuka: false,
                kataCari: '',
                jenjang: '',
                hanyaKosong: false,
                adaHasil: true,
                saringBagan() {
                    const q = this.kataCari.trim().toLowerCase();
                    const root = this.$refs.pohon;
                    if (!root) return;

                    const items = Array.from(root.querySelectorAll('.pohon-node, .pohon-daun')).reverse();

                    items.forEach((el) => {
                        const teks = (el.dataset.pohonTeks || el.textContent || '').toLowerCase();
                        const baris = el.classList.contains('pohon-baris') ? el : el.querySelector(':scope > .pohon-baris');
                        const adaPeringatan = !!(baris && baris.querySelector('.pohon-kosong-lencana'));
                        const anakTerlihat = Array.from(el.querySelectorAll(':scope > .pohon-anak > .pohon-node, :scope > .pohon-anak > .pohon-daun'))
                            .some((anak) => anak.dataset.pohonHidden !== 'true');
                        const cocokCari = !q || teks.includes(q);
                        const cocokJenjang = !this.jenjang || (el.dataset.pohonTingkat || '') === this.jenjang;
                        const cocokKosong = !this.hanyaKosong || adaPeringatan;
                        const tampil = (cocokCari && cocokJenjang && cocokKosong) || anakTerlihat;

                        el.dataset.pohonHidden = tampil ? 'false' : 'true';

                        if (el.tagName === 'DETAILS' && tampil && (q || this.jenjang || this.hanyaKosong)) {
                            el.open = true;
                        }
                    });

                    this.adaHasil = items.some((el) => el.dataset.pohonHidden !== 'true');
                }
            }"
        >
            <div class="pohon-filter-bar" data-hint-target="wilayah-bagan-filter">
                <input
                    type="search"
                    class="pohon-cari-input"
                    placeholder="Cari nama Dusun, RW, RT, atau Dasawisma di bagan..."
                    aria-label="Cari nama wilayah pada bagan struktur"
                    x-model="kataCari"
                    x-on:input.debounce.150ms="saringBagan()"
                />

                <select
                    id="pohon-saring-jenjang"
                    class="pohon-saring-jenjang"
                    data-hint-target="wilayah-jenjang"
                    aria-label="Saring menurut jenjang"
                    x-model="jenjang"
                    x-on:change="saringBagan()"
                >
                    <option value="">Semua jenjang</option>
                    <option value="DESA">Desa</option>
                    <option value="DUSUN">Dusun</option>
                    <option value="RW">RW</option>
                    <option value="RT">RT</option>
                    <option value="DASAWISMA">Dasawisma</option>
                </select>

                <button
                    type="button"
                    class="pohon-filter-toggle"
                    x-bind:aria-pressed="hanyaKosong ? 'true' : 'false'"
                    x-on:click="hanyaKosong = !hanyaKosong; saringBagan()"
                >
                    <span x-text="hanyaKosong ? 'Menampilkan cabang belum lengkap' : 'Hanya yang belum lengkap'">Hanya yang belum lengkap</span>
                </button>

                <button
                    type="button"
                    class="pohon-tombol-semua"
                    x-on:click="
                        semuaTerbuka = ! semuaTerbuka;
                        $refs.pohon.querySelectorAll('details').forEach((d) => d.open = semuaTerbuka);
                    "
                >
                    <span x-text="semuaTerbuka ? 'Tutup semua' : 'Buka semua'">Buka semua</span>
                </button>
            </div>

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
            </div>

            <div class="pohon-cari-kosong" x-show="! adaHasil" x-cloak>
                Tidak ada wilayah yang cocok. Coba kata lain, longgarkan saringan jenjang,
                atau matikan <strong>Hanya yang belum lengkap</strong>.
            </div>

            <div class="pohon-wilayah" x-ref="pohon" aria-label="Bagan struktur wilayah">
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
