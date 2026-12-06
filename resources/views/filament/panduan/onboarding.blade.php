@php
    $user = auth()->user();
    $peran = $user?->peran ?? 'KADER';
    $onboarding = \App\Support\Panduan::onboardingUntuk($peran);
    $jumlahLangkah = count($onboarding['langkah_interaktif']);
@endphp

@if ($user && $jumlahLangkah > 0)
    <div
        id="wisma-onboarding-backdrop"
        class="wisma-onboarding-backdrop"
        data-role="{{ $onboarding['peran'] }}"
        data-kunci="{{ $onboarding['kunci'] }}"
        data-buka="1"
        role="dialog"
        aria-modal="true"
        aria-labelledby="wisma-onboarding-title"
        hidden
    >
        <div class="wisma-onboarding-modal" tabindex="-1" data-sambutan-fokus>
            <div class="wisma-onboarding-head">
                <img src="{{ asset('images/dasa-lockup.svg') }}" alt="DASA" style="height:1.75rem;width:auto;" />

                <button
                    type="button"
                    class="wisma-btn-ghost"
                    style="min-height:2.25rem;padding:0.25rem 0.625rem;"
                    aria-label="Tutup sambutan"
                    data-wisma-lewati
                >
                    &times;
                </button>
            </div>

            <div class="wisma-onboarding-body">
                <div class="wisma-onboarding-hero">
                    <x-wisma ukuran="64" keadaan="wave" class="wisma-onboarding-wisma" />

                    <div style="min-width:0;">
                        <div class="wisma-onboarding-label">
                            Tur perdana &middot; {{ $onboarding['label_peran'] }}
                        </div>
                        <h2 id="wisma-onboarding-title">{{ $onboarding['judul'] }}</h2>
                        <p>{{ $onboarding['ringkasan'] }}</p>
                    </div>
                </div>

                <ul class="wisma-onboarding-list">
                    @foreach ($onboarding['sorotan'] as $poin)
                        <li>{{ $poin }}</li>
                    @endforeach
                </ul>

                <p class="wisma-onboarding-kaki">
                    Sambutan ini muncul sekali untuk akun ini. Panduan dapat dibuka lagi kapan saja lewat tombol
                    <strong>Panduan</strong> di kanan atas.
                </p>

                <div class="wisma-onboarding-actions">
                    <button type="button" class="wisma-btn-ghost" data-wisma-lewati>
                        Lewati, langsung masuk
                    </button>

                    <button type="button" class="wisma-btn-primary" data-wisma-mulai>
                        Mulai tur ({{ $jumlahLangkah }} langkah) &rarr;
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="wisma-onboarding-data">{!! json_encode($onboarding['langkah_interaktif'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
