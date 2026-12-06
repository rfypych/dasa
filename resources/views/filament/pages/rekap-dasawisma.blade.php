@php($rekap = $this->getRekap())
@php($baris = $rekap['baris'])
@php($jumlah = $rekap['jumlah'])
@php($pilihanWilayah = $this->pilihanWilayah())
@php($semuaMetrik = array_merge($rekap['kolom_hitungan'], $rekap['metrik']))

<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Pilih jenjang rekap</x-slot>
        <x-slot name="description">
            Rekap dihitung ulang dari data tersimpan setiap kali halaman dibuka.
            Baris berisi unit tepat di bawah wilayah yang dipilih.
        </x-slot>

        <div class="rekap-pemilih">
            <div>
                <label class="rekap-pemilih__label" for="rekap-tingkat">Jenjang</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="rekap-tingkat" wire:model.live="tingkat">
                        @foreach ($this->pilihanTingkat() as $kunci => $label)
                            <option value="{{ $kunci }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            <div>
                <label class="rekap-pemilih__label" for="rekap-wilayah">Wilayah</label>

                @if ($pilihanWilayah->count() > 1)
                    <x-filament::input.wrapper>
                        <x-filament::input.select id="rekap-wilayah" wire:model.live="wilayahId">
                            @foreach ($pilihanWilayah as $id => $nama)
                                <option value="{{ $id }}">{{ $nama }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                @elseif ($pilihanWilayah->isNotEmpty())
                    <p class="rekap-pemilih__tetap">{{ $pilihanWilayah->first() }}</p>
                @else
                    <p class="rekap-pemilih__tetap">Belum ada wilayah pada jenjang ini.</p>
                @endif
            </div>
        </div>
    </x-filament::section>

    @if (count($baris) === 0)
        <x-filament::section>
            <p class="rekap-kosong">
                @if ($rekap['root'])
                    {{ $rekap['root']->namaLengkap() }} belum memiliki
                    {{ strtolower($rekap['label_unit']) }} di bawahnya, atau belum ada
                    keluarga yang terdata di dalamnya.
                @else
                    Belum ada wilayah yang dapat direkap.
                @endif
                Tambahkan wilayah dan keluarga lewat halaman Wilayah dan Keluarga.
            </p>
        </x-filament::section>
    @else
        <x-filament::section>
            <x-slot name="heading">Rekap data dan kegiatan warga</x-slot>
            <x-slot name="description">
                {{ $rekap['root']?->namaLengkap() }} — angka keluarga, balita, pasangan usia subur,
                wanita usia subur, 3 buta, berkebutuhan khusus, ibu hamil, ibu menyusui, dan lanjut usia.
            </x-slot>

            <div class="gulir-samping rekap-lebar">
                <table class="tabel-dasawisma tabel-lebar">
                    <thead>
                        <tr>
                            <th class="nama-wilayah">{{ $rekap['label_unit'] }}</th>
                            @foreach ($rekap['kolom_hitungan'] as $kolom)
                                <th class="angka">{{ $kolom['label'] }}</th>
                            @endforeach
                            @foreach ($rekap['metrik'] as $m)
                                <th class="angka">{{ $m['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($baris as $r)
                            <tr>
                                <td class="nama-wilayah">{{ $r['nama'] }}</td>
                                @foreach ($rekap['kolom_hitungan'] as $kolom)
                                    <td class="angka">{{ $r[$kolom['kunci']] }}</td>
                                @endforeach
                                @foreach ($rekap['metrik'] as $m)
                                    <td class="angka">{{ $r[$m['kunci']] }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th class="nama-wilayah">Jumlah seluruh cakupan</th>
                            @foreach ($rekap['kolom_hitungan'] as $kolom)
                                <th class="angka">{{ $jumlah[$kolom['kunci']] }}</th>
                            @endforeach
                            @foreach ($rekap['metrik'] as $m)
                                <th class="angka">{{ $jumlah[$m['kunci']] }}</th>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="rekap-hp">
                @foreach ($baris as $r)
                    <article class="rekap-hp__kartu">
                        <h3 class="rekap-hp__nama">{{ $r['nama'] }}</h3>
                        <dl class="rekap-hp__angka">
                            @foreach ($semuaMetrik as $m)
                                <div class="rekap-hp__butir">
                                    <dt class="rekap-hp__label">{{ $m['label'] }}</dt>
                                    <dd class="rekap-hp__nilai">{{ $r[$m['kunci']] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </article>
                @endforeach

                <article class="rekap-hp__kartu rekap-hp__total">
                    <h3 class="rekap-hp__nama">Jumlah seluruh cakupan</h3>
                    <dl class="rekap-hp__angka">
                        @foreach ($semuaMetrik as $m)
                            <div class="rekap-hp__butir">
                                <dt class="rekap-hp__label">{{ $m['label'] }}</dt>
                                <dd class="rekap-hp__nilai">{{ $jumlah[$m['kunci']] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </article>
            </div>

            <p class="catatan-bawah">
                <span class="tampil-lebar">Geser tabel ke samping bila layar sempit.</span>
                Angka pada baris terakhir adalah jumlah seluruh cakupan, bukan hanya baris yang tampil.
            </p>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Rekap ibu hamil, kelahiran, dan kematian</x-slot>
            <x-slot name="description">
                Kehamilan dan nifas adalah keadaan pada bulan berjalan; kelahiran dan kematian
                dihitung dari peristiwa pada bulan yang sama.
            </x-slot>

            <div class="gulir-samping rekap-lebar">
                <table class="tabel-dasawisma tabel-lebar">
                    <thead>
                        <tr>
                            <th class="nama-wilayah">{{ $rekap['label_unit'] }}</th>
                            @foreach ($rekap['metrik_bumil'] as $m)
                                <th class="angka">{{ $m['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rekap['bumil_baris'] as $r)
                            <tr>
                                <td class="nama-wilayah">{{ $r['nama'] }}</td>
                                @foreach ($rekap['metrik_bumil'] as $m)
                                    <td class="angka">{{ $r[$m['kunci']] }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    @if ($rekap['bumil'])
                        <tfoot>
                            <tr>
                                <th class="nama-wilayah">Jumlah seluruh cakupan</th>
                                @foreach ($rekap['metrik_bumil'] as $m)
                                    <th class="angka">{{ $rekap['bumil'][$m['kunci']] }}</th>
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <div class="rekap-hp">
                @foreach ($rekap['bumil_baris'] as $r)
                    <article class="rekap-hp__kartu">
                        <h3 class="rekap-hp__nama">{{ $r['nama'] }}</h3>
                        <dl class="rekap-hp__angka">
                            @foreach ($rekap['metrik_bumil'] as $m)
                                <div class="rekap-hp__butir">
                                    <dt class="rekap-hp__label">{{ $m['label'] }}</dt>
                                    <dd class="rekap-hp__nilai">{{ $r[$m['kunci']] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </article>
                @endforeach

                @if ($rekap['bumil'])
                    <article class="rekap-hp__kartu rekap-hp__total">
                        <h3 class="rekap-hp__nama">Jumlah seluruh cakupan</h3>
                        <dl class="rekap-hp__angka">
                            @foreach ($rekap['metrik_bumil'] as $m)
                                <div class="rekap-hp__butir">
                                    <dt class="rekap-hp__label">{{ $m['label'] }}</dt>
                                    <dd class="rekap-hp__nilai">{{ $rekap['bumil'][$m['kunci']] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </article>
                @endif
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
