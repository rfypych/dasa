@php($identitas = $this->getIdentitas())
@php($periode = $this->getDaftarPeriode())
@php($riwayat = $this->getRiwayatTerakhir())

<x-filament-panels::page>
    <x-filament::section id="identitas">
        <x-slot name="heading">Identitas desa</x-slot>

        <dl class="identitas-grid">
            <div>
                <dt>Nama aplikasi</dt>
                <dd>{{ $identitas['nama_aplikasi'] ?: '-' }}</dd>
            </div>
            <div>
                <dt>Nama desa</dt>
                <dd>{{ $identitas['nama_desa'] ?: '-' }}</dd>
            </div>
            <div>
                <dt>Kecamatan</dt>
                <dd>{{ $identitas['kecamatan'] ?: '-' }}</dd>
            </div>
            <div>
                <dt>Kabupaten</dt>
                <dd>{{ $identitas['kabupaten'] ?: '-' }}</dd>
            </div>
            <div>
                <dt>Provinsi</dt>
                <dd>{{ $identitas['provinsi'] ?: '-' }}</dd>
            </div>
            <div>
                <dt>Ketua TP PKK</dt>
                <dd>{{ $identitas['nama_ketua_pkk'] ?: '-' }}</dd>
            </div>
            <div>
                <dt>Kepala desa</dt>
                <dd>{{ $identitas['nama_kepala_desa'] ?: '-' }}</dd>
            </div>
        </dl>
    </x-filament::section>

    <x-filament::section id="periode">
        <x-slot name="heading">Periode pendataan</x-slot>
        <x-slot name="description">
            Periode yang dikunci mencegah perubahan data pada rentang tanggalnya. Buka kunci hanya bila
            perbaikan memang diperlukan.
        </x-slot>

        @if ($periode->isEmpty())
            <p>Belum ada periode. Tekan <strong>Buat Periode</strong> di atas.</p>
        @else
            <div class="gulir-samping">
                <table class="tabel-sederhana">
                    <thead>
                        <tr>
                            <th>Nama periode</th>
                            <th>Mulai</th>
                            <th>Selesai</th>
                            <th>Keadaan</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($periode as $p)
                            <tr>
                                <td>{{ $p->nama }}</td>
                                <td>{{ $p->tanggal_mulai?->format('d/m/Y') ?? '-' }}</td>
                                <td>{{ $p->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                                <td>
                                    <x-filament::badge :color="$p->statusColor()">{{ $p->statusLabel() }}</x-filament::badge>
                                </td>
                                <td>
                                    @if ($p->terkunci)
                                        <x-filament::button
                                            size="sm"
                                            color="gray"
                                            wire:click="bukaPeriode({{ $p->id }})"
                                            wire:loading.attr="disabled"
                                        >
                                            Buka Kunci
                                        </x-filament::button>
                                    @else
                                        <x-filament::button
                                            size="sm"
                                            color="danger"
                                            wire:click="kunciPeriode({{ $p->id }})"
                                            wire:loading.attr="disabled"
                                        >
                                            Kunci Periode
                                        </x-filament::button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="catatan-bawah">
                <strong>Aktif</strong> berarti hari ini berada di dalam rentang periode.
                <strong>Selesai</strong> berarti rentangnya sudah lewat. <strong>Terkunci</strong> berarti data pada
                rentang itu tidak dapat diubah sampai kuncinya dibuka.
            </p>
        @endif
    </x-filament::section>

    <x-filament::section collapsible collapsed>
        <x-slot name="heading">Riwayat perubahan terakhir</x-slot>

        <ul class="daftar-riwayat">
            @foreach ($riwayat as $r)
                <li>
                    <span class="waktu">{{ $r->created_at?->format('d/m/Y H.i') }}</span>
                    <span>{{ $r->keterangan }}</span>
                    <span class="pelaku">{{ $r->pengguna?->name ? '(' . $r->pengguna->name . ')' : '' }}</span>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-panels::page>
