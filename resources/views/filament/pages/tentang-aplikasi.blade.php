@php($info = $this->getInfoProyek())

<x-filament-panels::page>
    <x-filament::section>
        <div class="tentang-hero">
            <div class="tentang-hero-kepala">
                <img
                    src="{{ asset('images/dasa-lockup.svg') }}"
                    alt="DASA"
                    class="tentang-logo"
                />
            </div>

            <p class="tentang-ringkasan">
                <strong>{{ $info['aplikasi'] }}</strong> adalah aplikasi pendataan Dasawisma untuk membantu kader dan
                pengurus TP PKK {{ $info['desa_mitra'] }} dalam mencatat data keluarga, anggota rumah tangga,
                peristiwa penting, rekap berjenjang, serta ekspor laporan resmi TP PKK di komputer maupun ponsel.
                Aplikasi ini didampingi oleh <strong>Wisma</strong>, maskot pemandu yang membantu pengguna
                mengenali setiap langkah pengisian di layar.
            </p>
        </div>
    </x-filament::section>

    <div class="tentang-grid">
        <x-filament::section>
            <x-slot name="heading">Kegiatan &amp; Pembimbingan</x-slot>
            <x-slot name="description">Pelaksanaan program Bakti Masyarakat bersama desa mitra.</x-slot>

            <dl class="identitas-grid tentang-dl">
                <div>
                    <dt>Program</dt>
                    <dd>{{ $info['program'] }}</dd>
                </div>
                <div>
                    <dt>Tahun</dt>
                    <dd>{{ $info['tahun'] }}</dd>
                </div>
                <div>
                    <dt>Sekolah</dt>
                    <dd>{{ $info['sekolah'] }}</dd>
                </div>
                <div>
                    <dt>Desa Mitra</dt>
                    <dd>{{ $info['desa_mitra'] }}</dd>
                </div>
                <div>
                    <dt>Guru Pembimbing</dt>
                    <dd>{{ $info['guru_pembimbing'] }}</dd>
                </div>
                <div>
                    <dt>Guru Pendamping</dt>
                    <dd>{{ $info['pendamping'] }}</dd>
                </div>
            </dl>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Pengembang &amp; Kontak</x-slot>
            <x-slot name="description">Saluran komunikasi untuk dukungan teknis dan pemeliharaan.</x-slot>

            <dl class="identitas-grid tentang-dl">
                <div>
                    <dt>Pengembang</dt>
                    <dd>{{ $info['pengembang'] }}</dd>
                </div>
                <div>
                    <dt>Asal Sekolah</dt>
                    <dd>{{ $info['sekolah'] }}</dd>
                </div>
                <div>
                    <dt>Email</dt>
                    <dd>
                        <a href="mailto:{{ $info['email'] }}" class="tentang-tautan">
                            {{ $info['email'] }}
                        </a>
                    </dd>
                </div>
                <div>
                    <dt>GitHub</dt>
                    <dd>
                        <a
                            href="{{ $info['github_url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="tentang-tautan"
                        >
                            github.com/{{ $info['github'] }}
                        </a>
                    </dd>
                </div>
            </dl>
        </x-filament::section>
    </div>
</x-filament-panels::page>
