@php
    use Filament\Support\Icons\Heroicon;

    $wajibLengkap = $kelengkapan['wajib_selesai'] === count($kelengkapan['wajib']);
    $wismaState = $wajibLengkap ? 'celebrate' : 'attention';
@endphp

<div class="kelengkapan" role="status" aria-live="polite" data-hint-target="keluarga-form-kelengkapan">
    <div class="kelengkapan-kepala">
        <div class="kelengkapan-wisma">
            <x-wisma ukuran="40" :keadaan="$wismaState" />

            <div>
                <strong>{{ $kelengkapan['selesai'] }}/{{ $kelengkapan['jumlah'] }} bagian terisi</strong>
                <p>
                    @if ($wajibLengkap)
                        Bagian wajib (A, B, dan E) sudah lengkap. Bagian F dan H boleh dikosongkan bila belum ada.
                    @else
                        Wisma mengingatkan: lengkapi Bagian A (keluarga), B (anggota), dan E (rumah) sebelum menyimpan.
                    @endif
                </p>
            </div>
        </div>

        <span class="kelengkapan-persen" aria-hidden="true">{{ $kelengkapan['persen'] }}%</span>
    </div>

    <div
        class="kelengkapan-bar"
        role="progressbar"
        aria-label="Kelengkapan formulir keluarga"
        aria-valuemin="0"
        aria-valuemax="{{ $kelengkapan['jumlah'] }}"
        aria-valuenow="{{ $kelengkapan['selesai'] }}"
    >
        <span style="width: {{ $kelengkapan['persen'] }}%"></span>
    </div>

    <ul class="kelengkapan-butir">
        @foreach (\App\Support\KelengkapanKeluarga::BAGIAN as $kode => $nama)
            <li @class(['is-terisi' => $kelengkapan['terisi'][$kode]])>
                @if ($kelengkapan['terisi'][$kode])
                    <x-filament::icon :icon="Heroicon::OutlinedCheck" />
                @else
                    <span class="kelengkapan-titik" aria-hidden="true"></span>
                @endif
                <span>Bagian {{ \App\Support\KelengkapanKeluarga::RINCIAN[$kode] }}: {{ $nama }}</span>
            </li>
        @endforeach
    </ul>
</div>
