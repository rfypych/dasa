/**
 * Mesin panduan sorot dan tur perdana Wisma untuk DASA.
 *
 * Tanpa dependensi dan tanpa jaringan. Gerak dihormati: bila pengguna memilih
 * "kurangi gerak", Wisma tidak beranimasi dan perpindahan sorotan berlangsung
 * seketika tanpa transisi.
 *
 * Prinsip penting:
 * - Sorotan memakai lapisan overlay mengambang (.wisma-spotlight-ring) agar
 *   tidak terpotong oleh ancestor ber-overflow:hidden dan dapat meluncur halus
 *   dari satu target ke target berikutnya.
 * - Hover kapsul langkah hanya menampilkan pratinjau (.wisma-preview-ring),
 *   tidak memindahkan kartu. Klik yang memindahkan langkah.
 * - Kartu tetap utuh selama tur (tidak dihancurkan tiap langkah), sehingga
 *   bilah kemajuan, posisi kartu, dan pergantian teks bertransisi mulus.
 * - Tekan Escape untuk menutup, panah kiri/kanan untuk berpindah langkah.
 */
(function () {
    'use strict';

    const AWALAN_SIMPAN = 'dasa_wisma_tur_v1_';
    const SIKLUS = ['wave', 'peek', 'hint', 'thinking', 'attention', 'success', 'celebrate'];
    const LABEL_EKSPRESI = {
        idle: 'Siaga',
        wave: 'Menyapa',
        peek: 'Mengintip',
        hint: 'Menunjuk',
        thinking: 'Berpikir',
        attention: 'Mengingatkan',
        success: 'Berhasil',
        celebrate: 'Merayakan',
    };

    let langkahAktif = [];
    let indeksSekarang = 0;
    let targetTersorot = null;
    let selectorTersorot = null;
    let targetPratinjau = null;
    let lapisanSorotan = null;
    let cincinSorotan = null;
    let cincinPratinjau = null;
    let kartu = null;
    let kunciPeran = null;
    let fokusSebelumnya = null;
    let bingkaiPosisi = null;
    let pengamatWisma = null;
    let hentiPelacakan = null;
    let timerTutupTur = null;
    let timerTutupSambutan = null;
    let moodTimer = null;
    let sidebarDibukaTur = false;

    /* Referensi simpul di dalam kartu panduan yang diperbarui tanpa merusak DOM. */
    let simpulKartu = null;

    function kurangiGerak() {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function sedangMengetik(simpul) {
        if (!simpul || simpul.nodeType !== 1) return false;

        const tag = simpul.tagName;
        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || simpul.isContentEditable;
    }

    function adalahSelectorSidebar(selector) {
        return typeof selector === 'string' && selector.indexOf('.fi-sidebar') !== -1;
    }

    function storeSidebar() {
        return window.Alpine && typeof window.Alpine.store === 'function'
            ? window.Alpine.store('sidebar')
            : null;
    }

    function sidebarTertutupMobile(el) {
        if (window.innerWidth >= 1024 || !el) return false;

        const sidebar = el.closest('.fi-sidebar');
        if (!sidebar) return false;

        const store = storeSidebar();
        if (store && typeof store.isOpen === 'boolean') {
            return !store.isOpen && !sidebar.classList.contains('fi-sidebar-open');
        }

        return !sidebar.classList.contains('fi-sidebar-open');
    }

    function elemenDiLuarLayar(el) {
        if (!el) return true;

        const r = el.getBoundingClientRect();
        return r.width <= 0 || r.height <= 0 || r.right <= 8 || r.left >= window.innerWidth - 8;
    }

    function bukaSidebarTur() {
        if (window.innerWidth >= 1024) return;

        const store = storeSidebar();
        if (!store || store.isOpen) return;

        store.open();
        sidebarDibukaTur = true;
    }

    function tutupSidebarTur() {
        if (!sidebarDibukaTur) return;

        sidebarDibukaTur = false;
        const store = storeSidebar();
        if (store && store.isOpen) {
            store.close();
        }
    }

    function cariTarget(selector, izinkanSidebarTertutup) {
        if (!selector) return null;

        let simpul;
        try {
            simpul = document.querySelectorAll(selector);
        } catch (_) {
            return null;
        }

        for (const el of simpul) {
            const r = el.getBoundingClientRect();
            if (r.width <= 0 || r.height <= 0) continue;

            if (window.getComputedStyle(el).visibility === 'hidden') continue;

            if (sidebarTertutupMobile(el)) {
                if (izinkanSidebarTertutup) return el;
                continue;
            }

            if (r.right <= 8 || r.left >= window.innerWidth - 8) continue;

            return el;
        }

        return null;
    }

    function cariTargetPratinjau(selector) {
        const langsung = cariTarget(selector, false);
        if (langsung) return langsung;

        if (window.innerWidth < 1024 && adalahSelectorSidebar(selector)) {
            return cariTarget('.fi-topbar-open-sidebar-btn', false);
        }

        return null;
    }

    function tandaiSelesai(kunci) {
        if (!kunci) return;

        try {
            localStorage.setItem(AWALAN_SIMPAN + kunci, '1');
        } catch (_) {
            /* Mode privat: sambutan akan muncul lagi, tidak apa-apa. */
        }
    }

    function sudahSelesai(kunci) {
        try {
            return localStorage.getItem(AWALAN_SIMPAN + kunci) === '1';
        } catch (_) {
            return false;
        }
    }

    function modalSambutan() {
        return document.getElementById('wisma-onboarding-backdrop');
    }

    function buat(tag, kelas, teks) {
        const el = document.createElement(tag);
        if (kelas) el.className = kelas;
        if (teks !== undefined) el.textContent = teks;
        return el;
    }

    /* ---------- Lapisan sorotan dan pratinjau mengambang ---------- */

    function pastikanLapisanSorotan() {
        if (lapisanSorotan && document.body.contains(lapisanSorotan)) return;

        lapisanSorotan = buat('div', 'wisma-spotlight-layer');
        lapisanSorotan.setAttribute('aria-hidden', 'true');

        cincinSorotan = buat('div', 'wisma-spotlight-ring');
        cincinPratinjau = buat('div', 'wisma-preview-ring');

        lapisanSorotan.appendChild(cincinSorotan);
        lapisanSorotan.appendChild(cincinPratinjau);
        document.body.appendChild(lapisanSorotan);
    }

    function hitungKotakTarget(el) {
        const r = el.getBoundingClientRect();
        const pad = 6;
        const kiri = Math.max(4, r.left - pad);
        const atas = Math.max(4, r.top - pad);
        const kanan = Math.min(window.innerWidth - 4, r.right + pad);
        let batasBawah = window.innerHeight - 4;

        if (window.innerWidth < 768 && kartu) {
            const kRect = kartu.getBoundingClientRect();
            if (kRect.top > 80 && r.bottom > kRect.top - 8 && r.top < kRect.top - 48) {
                batasBawah = kRect.top - 10;
            }
        }

        const bawah = Math.min(batasBawah, r.bottom + pad);
        const radiusGaya = parseFloat(window.getComputedStyle(el).borderRadius || '0') || 12;
        const radius = Math.min(24, Math.max(10, radiusGaya + 2));

        return {
            top: Math.round(atas),
            left: Math.round(kiri),
            width: Math.max(24, Math.round(kanan - kiri)),
            height: Math.max(24, Math.round(bawah - atas)),
            radius: Math.round(radius),
        };
    }

    function perbaruiCincinSorotan() {
        if (!cincinSorotan) return;

        if (
            selectorTersorot &&
            (!targetTersorot ||
                !document.contains(targetTersorot) ||
                sidebarTertutupMobile(targetTersorot) ||
                elemenDiLuarLayar(targetTersorot))
        ) {
            targetTersorot = cariTarget(selectorTersorot, false);
        }

        if (
            !targetTersorot ||
            !document.contains(targetTersorot) ||
            sidebarTertutupMobile(targetTersorot) ||
            elemenDiLuarLayar(targetTersorot)
        ) {
            cincinSorotan.classList.remove('is-visible');
            return;
        }

        const k = hitungKotakTarget(targetTersorot);
        cincinSorotan.style.top = k.top + 'px';
        cincinSorotan.style.left = k.left + 'px';
        cincinSorotan.style.width = k.width + 'px';
        cincinSorotan.style.height = k.height + 'px';
        cincinSorotan.style.borderRadius = k.radius + 'px';
        cincinSorotan.classList.add('is-visible');
    }

    function perbaruiCincinPratinjau() {
        if (!cincinPratinjau) return;

        if (
            !targetPratinjau ||
            !document.contains(targetPratinjau) ||
            sidebarTertutupMobile(targetPratinjau) ||
            elemenDiLuarLayar(targetPratinjau)
        ) {
            cincinPratinjau.classList.remove('is-visible');
            return;
        }

        const k = hitungKotakTarget(targetPratinjau);
        cincinPratinjau.style.top = k.top + 'px';
        cincinPratinjau.style.left = k.left + 'px';
        cincinPratinjau.style.width = k.width + 'px';
        cincinPratinjau.style.height = k.height + 'px';
        cincinPratinjau.style.borderRadius = (k.radius + 2) + 'px';
        cincinPratinjau.classList.add('is-visible');
    }

    function bersihkanPratinjau() {
        targetPratinjau = null;
        if (cincinPratinjau) {
            cincinPratinjau.classList.remove('is-visible');
        }
    }

    function bersihkanSorotan() {
        bersihkanPratinjau();
        targetTersorot = null;
        selectorTersorot = null;
        if (cincinSorotan) {
            cincinSorotan.classList.remove('is-visible');
        }
    }

    function hentikanPelacakan() {
        if (hentiPelacakan) {
            hentiPelacakan();
            hentiPelacakan = null;
        }
    }

    function lacakSelama(durasiMs) {
        hentikanPelacakan();
        if (kurangiGerak()) {
            perbaruiCincinSorotan();
            perbaruiCincinPratinjau();
            posisikanKartu(targetTersorot);
            return;
        }

        const mulai = performance.now();
        let rafId = 0;
        let aktif = true;

        function langkahFrame(sekarang) {
            if (!aktif) return;
            perbaruiCincinSorotan();
            perbaruiCincinPratinjau();
            posisikanKartu(targetTersorot);

            if (sekarang - mulai < durasiMs) {
                rafId = window.requestAnimationFrame(langkahFrame);
            } else {
                aktif = false;
                hentiPelacakan = null;
            }
        }

        rafId = window.requestAnimationFrame(langkahFrame);
        hentiPelacakan = function () {
            aktif = false;
            if (rafId) window.cancelAnimationFrame(rafId);
        };
    }

    /* ---------- Sambutan pertama ---------- */

    function tutupSambutan(tandai) {
        const modal = modalSambutan();
        if (!modal || modal.hidden) return;

        if (timerTutupSambutan) {
            window.clearTimeout(timerTutupSambutan);
            timerTutupSambutan = null;
        }

        const selesaiTutup = function () {
            modal.hidden = true;
            modal.classList.remove('is-visible', 'is-closing');
            document.documentElement.style.removeProperty('overflow');
            document.body.style.removeProperty('overflow');

            if (tandai) tandaiSelesai(modal.dataset.kunci || modal.dataset.role);
            if (fokusSebelumnya && document.contains(fokusSebelumnya)) {
                fokusSebelumnya.focus({ preventScroll: true });
            }
            fokusSebelumnya = null;
        };

        if (kurangiGerak()) {
            selesaiTutup();
            return;
        }

        modal.classList.remove('is-visible');
        modal.classList.add('is-closing');
        timerTutupSambutan = window.setTimeout(selesaiTutup, 180);
    }

    function bukaSambutan(kunci, paksa) {
        const modal = modalSambutan();
        if (!modal) return;

        const kunciAman = kunci || modal.dataset.kunci || modal.dataset.role;
        if (!paksa && sudahSelesai(kunciAman)) return;

        if (timerTutupSambutan) {
            window.clearTimeout(timerTutupSambutan);
            timerTutupSambutan = null;
        }

        fokusSebelumnya = document.activeElement;
        modal.classList.remove('is-closing');
        modal.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';

        window.requestAnimationFrame(function () {
            modal.classList.add('is-visible');
            const fokus = modal.querySelector('[data-sambutan-fokus]') || modal.querySelector('button');
            if (fokus) fokus.focus({ preventScroll: true });
        });
    }

    /* ---------- Penutupan tur ---------- */

    function tutupTur(tandai) {
        document.documentElement.classList.remove('wisma-tur-aktif');
        hentikanPelacakan();
        bersihkanSorotan();
        tutupSidebarTur();

        if (timerTutupTur) {
            window.clearTimeout(timerTutupTur);
            timerTutupTur = null;
        }

        if (tandai) tandaiSelesai(kunciPeran);

        const lepas = function () {
            if (kartu) {
                kartu.remove();
                kartu = null;
                simpulKartu = null;
            }
            if (lapisanSorotan) {
                lapisanSorotan.remove();
                lapisanSorotan = null;
                cincinSorotan = null;
                cincinPratinjau = null;
            }
            if (fokusSebelumnya && document.contains(fokusSebelumnya)) {
                fokusSebelumnya.focus({ preventScroll: true });
            }
            fokusSebelumnya = null;
            langkahAktif = [];
            indeksSekarang = 0;
        };

        if (!kartu || kurangiGerak()) {
            lepas();
            return;
        }

        kartu.classList.remove('is-open');
        kartu.classList.add('is-closing');
        timerTutupTur = window.setTimeout(lepas, 180);
    }

    /* ---------- Kartu panduan ---------- */

    function posisikanKartu(target) {
        if (!kartu) return;

        if (window.innerWidth < 768 || !target) {
            kartu.style.left = '';
            kartu.style.top = '';
            return;
        }

        const jarak = 16;
        const celah = 16;
        const r = target.getBoundingClientRect();
        const k = kartu.getBoundingClientRect();
        const lebar = Math.min(k.width || 416, window.innerWidth - jarak * 2);
        const tinggi = Math.min(k.height || 340, window.innerHeight - jarak * 2);
        const kiriMaks = Math.max(jarak, window.innerWidth - lebar - jarak);

        let atas = r.bottom + celah;
        if (atas > window.innerHeight - tinggi - jarak) {
            const diAtas = r.top - tinggi - celah;
            if (diAtas >= jarak) {
                atas = diAtas;
            } else {
                // Jika target tinggi (mis. tabel/bagan penuh), posisikan di kanan/bawah nyaman.
                atas = Math.max(jarak, window.innerHeight - tinggi - jarak);
            }
        }

        const kiri = Math.min(Math.max(jarak, r.left), kiriMaks);
        kartu.style.top = Math.round(atas) + 'px';
        kartu.style.left = Math.round(kiri) + 'px';
    }

    function jadwalkanPosisi() {
        if (bingkaiPosisi || (!kartu && !targetTersorot)) return;

        bingkaiPosisi = window.requestAnimationFrame(function () {
            bingkaiPosisi = null;
            perbaruiCincinSorotan();
            perbaruiCincinPratinjau();
            posisikanKartu(targetTersorot);
        });
    }

    function terapkanWisma(wadah, keadaan, tampilkanMood) {
        const templat = document.getElementById('wisma-inline-svg-template');
        if (!wadah || !templat) return;

        wadah.replaceChildren(templat.content.cloneNode(true));

        const svg = wadah.querySelector('svg');
        if (!svg) return;

        const ganti = function (kelasDasar, kelasBaru) {
            const el = svg.querySelector('.' + kelasDasar);
            if (!el) return;

            Array.from(el.classList)
                .filter(function (nama) { return nama.indexOf(kelasDasar + '-') === 0; })
                .forEach(function (nama) { el.classList.remove(nama); });

            el.classList.add(kelasDasar + '-' + kelasBaru);
        };

        ganti('wisma-body', keadaan);
        ganti('wisma-eyes', keadaan);
        ganti('wisma-eye-left', keadaan);
        ganti('wisma-eye-right', keadaan);

        wadah.dataset.wismaKeadaan = keadaan;

        if (simpulKartu && simpulKartu.mood) {
            const label = LABEL_EKSPRESI[keadaan] || keadaan;
            simpulKartu.mood.textContent = label;
            if (tampilkanMood) {
                simpulKartu.mood.classList.add('is-visible');
                if (moodTimer) window.clearTimeout(moodTimer);
                moodTimer = window.setTimeout(function () {
                    if (simpulKartu && simpulKartu.mood) {
                        simpulKartu.mood.classList.remove('is-visible');
                    }
                }, 1300);
            }
        }

        pasangPenghematGerak();
    }

    function pasangPenghematGerak() {
        if (!('IntersectionObserver' in window)) return;

        if (!pengamatWisma) {
            pengamatWisma = new IntersectionObserver(function (entri) {
                entri.forEach(function (item) {
                    item.target.classList.toggle('wisma-istirahat', !item.isIntersecting);
                });
            }, { rootMargin: '120px' });
        }

        document.querySelectorAll('.wisma-svg').forEach(function (svg) {
            if (svg.dataset.dipantau === '1') return;

            svg.dataset.dipantau = '1';
            pengamatWisma.observe(svg);
        });
    }

    function tombolLangkah(step, idx) {
        const btn = buat('button', 'wisma-coachmark__step-btn', (idx + 1) + '. ' + (step.shortLabel || step.title));
        btn.type = 'button';
        btn.dataset.stepIdx = String(idx);

        btn.addEventListener('mouseenter', function () {
            if (idx === indeksSekarang) return;

            targetPratinjau = cariTargetPratinjau(langkahAktif[idx] && langkahAktif[idx].selector);
            if (targetPratinjau === targetTersorot) targetPratinjau = null;
            perbaruiCincinPratinjau();
        });

        btn.addEventListener('mouseleave', bersihkanPratinjau);
        btn.addEventListener('focus', function () {
            if (idx === indeksSekarang) return;

            targetPratinjau = cariTargetPratinjau(langkahAktif[idx] && langkahAktif[idx].selector);
            if (targetPratinjau === targetTersorot) targetPratinjau = null;
            perbaruiCincinPratinjau();
        });
        btn.addEventListener('blur', bersihkanPratinjau);
        btn.addEventListener('click', function () {
            bersihkanPratinjau();
            tampilkanLangkah(idx);
        });

        return btn;
    }

    function bangunKartu() {
        kartu = document.createElement('aside');
        kartu.className = 'wisma-coachmark';
        kartu.setAttribute('role', 'dialog');
        kartu.setAttribute('aria-modal', 'true');
        kartu.setAttribute('aria-label', 'Panduan interaktif Wisma');
        kartu.tabIndex = -1;

        const progressTrack = buat('div', 'wisma-coachmark__progress');
        const progressFill = buat('span', 'wisma-coachmark__progress-fill');
        progressTrack.appendChild(progressFill);
        kartu.appendChild(progressTrack);

        const atas = buat('div', 'wisma-coachmark__atas');

        const slot = buat('button', 'wisma-coachmark__slot');
        slot.type = 'button';
        slot.title = 'Klik Wisma untuk mencoba ekspresi lain';
        slot.setAttribute('aria-label', 'Ganti ekspresi animasi Wisma');
        atas.appendChild(slot);

        const isi = buat('div', 'wisma-coachmark__isi');
        isi.setAttribute('aria-live', 'polite');
        const meta = buat('div', 'wisma-coachmark__meta');
        const langkahLabel = buat('div', 'wisma-coachmark__langkah');
        const mood = buat('span', 'wisma-coachmark__mood');
        mood.setAttribute('aria-hidden', 'true');
        meta.appendChild(langkahLabel);
        meta.appendChild(mood);
        const judul = buat('div', 'wisma-coachmark__judul');
        const teks = buat('p', 'wisma-coachmark__teks');
        isi.appendChild(meta);
        isi.appendChild(judul);
        isi.appendChild(teks);
        atas.appendChild(isi);

        const tutup = buat('button', 'wisma-coachmark__tutup', '\u00d7');
        tutup.type = 'button';
        tutup.setAttribute('aria-label', 'Tutup panduan');
        tutup.addEventListener('click', function () { tutupTur(true); });
        atas.appendChild(tutup);

        const petunjukLangkah = window.innerWidth < 768
            ? 'Ketuk langkah di bawah untuk berpindah bagian.'
            : 'Klik langkah untuk pindah. Arahkan kursor untuk melihat lokasinya lebih dulu.';

        kartu.appendChild(atas);
        kartu.appendChild(buat('div', 'wisma-coachmark__petunjuk', petunjukLangkah));

        const daftarLangkah = buat('div', 'wisma-coachmark__steps');
        daftarLangkah.setAttribute('aria-label', 'Pilih langkah panduan');
        const pillButtons = langkahAktif.map(function (s, idx) {
            const b = tombolLangkah(s, idx);
            daftarLangkah.appendChild(b);
            return b;
        });
        kartu.appendChild(daftarLangkah);

        const kaki = buat('div', 'wisma-coachmark__kaki');

        const lewati = buat('button', 'wisma-coachmark__lewati', 'Lewati');
        lewati.type = 'button';
        lewati.addEventListener('click', function () { tutupTur(true); });
        kaki.appendChild(lewati);

        const navigasi = buat('div', 'wisma-coachmark__navigasi');

        const kembali = buat('button', 'wisma-coachmark__kembali', 'Sebelumnya');
        kembali.type = 'button';
        kembali.addEventListener('click', function () {
            bersihkanPratinjau();
            tampilkanLangkah(indeksSekarang - 1);
        });
        navigasi.appendChild(kembali);

        const lanjut = buat('button', 'wisma-coachmark__lanjut', 'Lanjut');
        lanjut.type = 'button';
        lanjut.addEventListener('click', function () {
            bersihkanPratinjau();
            if (indeksSekarang === langkahAktif.length - 1) {
                tutupTur(true);
            } else {
                tampilkanLangkah(indeksSekarang + 1);
            }
        });
        navigasi.appendChild(lanjut);

        kaki.appendChild(navigasi);
        kartu.appendChild(kaki);

        slot.addEventListener('click', function () {
            const sekarang = slot.dataset.wismaKeadaan || 'wave';
            const posisi = SIKLUS.indexOf(sekarang);
            const berikut = SIKLUS[(posisi + 1) % SIKLUS.length];
            terapkanWisma(slot, berikut, true);
        });

        kartu.addEventListener('keydown', function (e) {
            if (e.key === 'Tab') {
                const fokus = Array.from(kartu.querySelectorAll('button:not([disabled]):not([hidden])'));
                if (!fokus.length) return;

                const pertama = fokus[0];
                const terakhir = fokus[fokus.length - 1];

                if (e.shiftKey && document.activeElement === pertama) {
                    e.preventDefault();
                    terakhir.focus();
                } else if (!e.shiftKey && document.activeElement === terakhir) {
                    e.preventDefault();
                    pertama.focus();
                }
            }
        });

        simpulKartu = {
            progressFill: progressFill,
            slot: slot,
            mood: mood,
            isi: isi,
            langkahLabel: langkahLabel,
            judul: judul,
            teks: teks,
            pillButtons: pillButtons,
            kembali: kembali,
            lanjut: lanjut,
        };

        document.body.appendChild(kartu);

        window.requestAnimationFrame(function () {
            if (kartu) kartu.classList.add('is-open');
        });
    }

    function tampilkanLangkah(indeks) {
        if (!langkahAktif.length) return;

        const pertamaKali = !kartu;
        indeksSekarang = Math.max(0, Math.min(indeks, langkahAktif.length - 1));
        const step = langkahAktif[indeksSekarang];

        pastikanLapisanSorotan();
        bersihkanPratinjau();

        const perluSidebar = adalahSelectorSidebar(step.selector);
        if (perluSidebar) {
            bukaSidebarTur();
        } else {
            tutupSidebarTur();
        }

        selectorTersorot = step.selector || null;
        let target = cariTarget(step.selector, false);
        targetTersorot = target;

        if (target && !target.closest('.fi-sidebar')) {
            const rect = target.getBoundingClientRect();
            if (window.innerWidth < 768) {
                const batasBawah = window.innerHeight - 320;
                if (rect.top < 76 || rect.bottom > batasBawah) {
                    const targetTop = Math.max(0, window.scrollY + rect.top - 78);
                    window.scrollTo({
                        top: targetTop,
                        behavior: kurangiGerak() ? 'auto' : 'smooth',
                    });
                }
            } else {
                const diluar = rect.top < 72 || rect.bottom > window.innerHeight - 72;
                if (diluar) {
                    target.scrollIntoView({
                        behavior: kurangiGerak() ? 'auto' : 'smooth',
                        block: 'center',
                        inline: 'nearest',
                    });
                }
            }
        }

        if (pertamaKali) {
            bangunKartu();
        }

        const persen = Math.round(((indeksSekarang + 1) / langkahAktif.length) * 100);
        simpulKartu.progressFill.style.width = persen + '%';

        if (!pertamaKali && !kurangiGerak()) {
            simpulKartu.isi.classList.remove('is-swap');
            void simpulKartu.isi.offsetWidth;
            simpulKartu.isi.classList.add('is-swap');
        }

        simpulKartu.langkahLabel.textContent = 'Langkah ' + (indeksSekarang + 1) + ' dari ' + langkahAktif.length;
        simpulKartu.judul.textContent = step.title;
        simpulKartu.teks.textContent = step.instruction;

        simpulKartu.pillButtons.forEach(function (btn, idx) {
            if (idx === indeksSekarang) {
                btn.setAttribute('aria-current', 'step');
            } else {
                btn.removeAttribute('aria-current');
            }
        });

        simpulKartu.kembali.hidden = indeksSekarang === 0;
        simpulKartu.lanjut.textContent = indeksSekarang === langkahAktif.length - 1 ? 'Selesai' : 'Lanjut';

        const keadaan = step.wismaState || SIKLUS[indeksSekarang % SIKLUS.length];
        terapkanWisma(simpulKartu.slot, keadaan, false);

        if (pertamaKali) {
            kartu.focus({ preventScroll: true });
        }

        perbaruiCincinSorotan();
        posisikanKartu(target);
        lacakSelama(perluSidebar ? 540 : 460);
    }

    /* ---------- Pendamping Wisma ---------- */

    let timerPendamping = null;
    let pantauPendampingTerpasang = false;

    function simpulPendamping() {
        return document.querySelector('[data-wisma-pendamping]');
    }

    /** Tulis teks hanya bila berbeda, supaya tidak memicu perubahan DOM berulang. */
    function tulisTeks(simpul, teks) {
        if (simpul && simpul.textContent !== teks) simpul.textContent = teks;
    }

    /**
     * Isi pendamping mengikuti halaman yang sedang dibuka. Setiap langkah
     * formulir punya pengingatnya sendiri di dalam bagian wizard, jadi baris
     * ini cukup menyebut gambaran halaman.
     */
    function isiPendamping() {
        const akar = simpulPendamping();
        if (!akar) return;

        const halaman = (bacaData('wisma-langkah-data') || {}).halaman || {};

        tulisTeks(akar.querySelector('[data-wisma-pendamping-judul]'), halaman.judul || 'Tanya Wisma');
        tulisTeks(akar.querySelector('[data-wisma-pendamping-isi]'), halaman.awalan || '');
    }

    /**
     * Koneksi putus berarti isian belum tersimpan. Tanda ini dipasang pada
     * pendamping halaman dan pada pengingat di dalam langkah formulir.
     */
    function perbaruiTandaLuring() {
        const daring = navigator.onLine !== false;

        document.querySelectorAll('[data-wisma-pendamping]').forEach(function (akar) {
            akar.dataset.luring = daring ? '0' : '1';
        });

        document.querySelectorAll('[data-wisma-pendamping-luring]').forEach(function (tanda) {
            tanda.hidden = daring;
        });
    }

    function siapkanPendamping() {
        isiPendamping();
        perbaruiTandaLuring();
    }

    /**
     * Sebagian halaman digambar ulang Livewire tanpa memuat ulang dokumen,
     * sehingga tanda luring perlu dipasang kembali setelah pembaruan.
     */
    function pantauPembaruanPendamping() {
        if (pantauPendampingTerpasang || !window.Livewire || typeof window.Livewire.hook !== 'function') {
            return;
        }

        pantauPendampingTerpasang = true;

        window.Livewire.hook('morph.updated', function () {
            if (timerPendamping) return;

            timerPendamping = window.setTimeout(function () {
                timerPendamping = null;
                siapkanPendamping();
            }, 60);
        });
    }

    /* ---------- API publik ---------- */

    function bacaData(id) {
        const simpul = document.getElementById(id);
        if (!simpul) return null;

        try {
            return JSON.parse(simpul.textContent || 'null');
        } catch (_) {
            return null;
        }
    }

    function saringLangkahTersedia(steps) {
        if (!Array.isArray(steps)) return [];

        const cocok = steps.filter(function (step) {
            if (window.innerWidth < 1024 && adalahSelectorSidebar(step.selector)) {
                return !!document.querySelector(step.selector);
            }

            return !!cariTarget(step.selector, false);
        });

        return cocok.length ? cocok : steps;
    }

    window.WismaPanduan = {
        tunjukkan: function () {
            const data = bacaData('wisma-langkah-data');
            if (!data) return;

            this.start(data.langkah || [], data.peran, data.kunci);
        },

        start: function (steps, peran, kunci) {
            if (timerTutupTur) {
                window.clearTimeout(timerTutupTur);
                timerTutupTur = null;
            }
            if (kartu) {
                kartu.remove();
                kartu = null;
                simpulKartu = null;
            }

            tutupSambutan(true);
            kunciPeran = kunci || peran || null;
            fokusSebelumnya = document.activeElement;

            const dipakai = saringLangkahTersedia(steps);

            if (!dipakai.length) {
                fokusSebelumnya = null;
                return;
            }

            document.documentElement.classList.add('wisma-tur-aktif');

            langkahAktif = dipakai;
            tampilkanLangkah(0);
        },

        openOnboarding: bukaSambutan,

        dismissOnboarding: function (kunci) {
            tutupSambutan(true);
            if (kunci) tandaiSelesai(kunci);
        },

        close: function () {
            tutupTur(false);
        },

        sudahLihatSambutan: function (kunci) {
            return sudahSelesai(kunci);
        },
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modal = modalSambutan();
            if (modal && !modal.hidden) {
                tutupSambutan(true);
                return;
            }

            if (langkahAktif.length) tutupTur(true);
            return;
        }

        if (!langkahAktif.length) return;
        if (e.altKey || e.ctrlKey || e.metaKey) return;
        if (sedangMengetik(e.target)) return;

        if (e.key === 'ArrowRight') {
            e.preventDefault();
            if (indeksSekarang < langkahAktif.length - 1) tampilkanLangkah(indeksSekarang + 1);
        }

        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            if (indeksSekarang > 0) tampilkanLangkah(indeksSekarang - 1);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Tab') return;

        const modal = modalSambutan();
        if (!modal || modal.hidden) return;

        const fokus = Array.from(modal.querySelectorAll('button:not([disabled]), a[href]'));
        if (!fokus.length) return;

        const pertama = fokus[0];
        const terakhir = fokus[fokus.length - 1];

        if (e.shiftKey && document.activeElement === pertama) {
            e.preventDefault();
            terakhir.focus();
        } else if (!e.shiftKey && document.activeElement === terakhir) {
            e.preventDefault();
            pertama.focus();
        }
    });

    window.addEventListener('resize', jadwalkanPosisi);
    window.addEventListener('scroll', jadwalkanPosisi, { passive: true });

    // Saat koneksi putus, Wisma memberi tahu lebih dahulu supaya pengguna
    // tidak mengira isian sudah tersimpan padahal belum terkirim.
    window.addEventListener('online', perbaruiTandaLuring);
    window.addEventListener('offline', perbaruiTandaLuring);

    document.addEventListener('livewire:init', pantauPembaruanPendamping);

    function inisialisasiHalaman() {
        pasangPenghematGerak();
        siapkanPendamping();
        pantauPembaruanPendamping();

        const modal = modalSambutan();
        if (modal && modal.dataset.buka === '1') {
            bukaSambutan(modal.dataset.kunci, false);
        }
    }

    document.addEventListener('livewire:navigated', function () {
        if (langkahAktif.length) tutupTur(false);
        inisialisasiHalaman();
    });

    document.addEventListener('click', function (e) {
        const bukaPanduan = e.target.closest('[data-wisma-pendamping-panduan]');

        if (bukaPanduan) {
            e.preventDefault();

            const pemicu = document.querySelector('.wisma-hint-trigger');
            if (pemicu) pemicu.click();
            return;
        }

        const mulai = e.target.closest('[data-wisma-mulai]');

        if (mulai) {
            const modal = modalSambutan();
            if (!modal) return;

            let langkah = [];
            const data = document.getElementById('wisma-onboarding-data');

            if (data) {
                try {
                    langkah = JSON.parse(data.textContent || '[]');
                } catch (_) {
                    langkah = [];
                }
            }

            window.WismaPanduan.start(langkah, modal.dataset.role, modal.dataset.kunci);
            return;
        }

        const lewati = e.target.closest('[data-wisma-lewati]');

        if (lewati) {
            const modal = modalSambutan();
            tutupSambutan(true);

            if (modal) {
                tandaiSelesai(modal.dataset.kunci || modal.dataset.role);
            }
            return;
        }

        const tunjukkan = e.target.closest('[data-wisma-tunjukkan]');

        if (tunjukkan) {
            window.setTimeout(function () {
                window.WismaPanduan.tunjukkan();
            }, 180);
            return;
        }

        const sambutan = e.target.closest('[data-wisma-sambutan]');

        if (sambutan) {
            window.setTimeout(function () {
                window.WismaPanduan.openOnboarding(sambutan.dataset.wismaSambutan, true);
            }, 180);
        }
    });

    document.addEventListener('DOMContentLoaded', inisialisasiHalaman);
})();
