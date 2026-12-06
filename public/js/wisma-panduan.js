/**
 * Mesin panduan sorot dan tur perdana Wisma untuk DASA.
 *
 * Tanpa dependensi dan tanpa jaringan. Gerak dihormati: bila pengguna memilih
 * "kurangi gerak", Wisma tidak beranimasi dan gulir target tidak halus.
 *
 * Prinsip penting:
 * - Hover kapsul langkah hanya menampilkan pratinjau, tidak memindahkan kartu.
 *   Klik yang memindahkan langkah, jadi kursor tidak pernah "mengejar" kartu.
 * - Kartu tidak pernah terpotong tepi layar; di ponsel kartu menempel di bawah.
 * - Tekan Escape untuk menutup, panah kiri/kanan untuk berpindah langkah.
 */
(function () {
    'use strict';

    const AWALAN_SIMPAN = 'dasa_wisma_tur_v1_';
    const SIKLUS = ['wave', 'peek', 'hint', 'thinking', 'attention', 'success', 'celebrate'];

    let langkahAktif = [];
    let indeksSekarang = 0;
    let targetTersorot = null;
    let targetPratinjau = null;
    let kartu = null;
    let kunciPeran = null;
    let fokusSebelumnya = null;
    let bingkaiPosisi = null;
    let pengamatWisma = null;

    function kurangiGerak() {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    /*
     * Saat panduan menyorot kolom pencarian atau formulir, panah kiri/kanan
     * harus tetap memindahkan kursor di dalam isian, bukan memindahkan langkah.
     */
    function sedangMengetik(simpul) {
        if (!simpul || simpul.nodeType !== 1) return false;

        const tag = simpul.tagName;
        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || simpul.isContentEditable;
    }

    function cariTarget(selector) {
        if (!selector) return null;

        let simpul;
        try {
            simpul = document.querySelectorAll(selector);
        } catch (_) {
            return null;
        }

        for (const el of simpul) {
            const r = el.getBoundingClientRect();
            if (r.width > 0 && r.height > 0) return el;
        }

        return null;
    }

    function bersihkanPratinjau() {
        if (targetPratinjau) {
            targetPratinjau.classList.remove('wisma-preview-target');
            targetPratinjau = null;
        }
    }

    function bersihkanSorotan() {
        bersihkanPratinjau();

        if (targetTersorot) {
            targetTersorot.classList.remove('wisma-spotlight-target');
            targetTersorot = null;
        }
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

    function tutupSambutan(tandai) {
        const modal = modalSambutan();
        if (!modal || modal.hidden) return;

        modal.hidden = true;
        document.documentElement.style.removeProperty('overflow');
        document.body.style.removeProperty('overflow');

        if (tandai) tandaiSelesai(modal.dataset.kunci || modal.dataset.role);
        if (fokusSebelumnya && document.contains(fokusSebelumnya)) {
            fokusSebelumnya.focus({ preventScroll: true });
        }
        fokusSebelumnya = null;
    }

    function tutupTur(tandai) {
        bersihkanSorotan();

        if (kartu) {
            kartu.remove();
            kartu = null;
        }

        if (tandai) tandaiSelesai(kunciPeran);

        if (fokusSebelumnya && document.contains(fokusSebelumnya)) {
            fokusSebelumnya.focus({ preventScroll: true });
        }
        fokusSebelumnya = null;
        langkahAktif = [];
        indeksSekarang = 0;
    }

    /* ---------- Kartu panduan ---------- */

    function buat(tag, kelas, teks) {
        const el = document.createElement(tag);
        if (kelas) el.className = kelas;
        if (teks !== undefined) el.textContent = teks;
        return el;
    }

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
            atas = diAtas >= jarak ? diAtas : Math.max(jarak, window.innerHeight - tinggi - jarak);
        }

        kartu.style.top = Math.round(atas) + 'px';
        kartu.style.left = Math.round(Math.min(Math.max(jarak, r.left), kiriMaks)) + 'px';
    }

    function jadwalkanPosisi() {
        if (bingkaiPosisi || !kartu) return;

        bingkaiPosisi = window.requestAnimationFrame(function () {
            bingkaiPosisi = null;
            posisikanKartu(targetTersorot);
        });
    }

    function terapkanWisma(wadah, keadaan) {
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
        if (idx === indeksSekarang) btn.setAttribute('aria-current', 'step');

        btn.addEventListener('mouseenter', function () {
            if (idx === indeksSekarang) return;

            bersihkanPratinjau();
            const calon = cariTarget(langkahAktif[idx] && langkahAktif[idx].selector);
            if (calon && calon !== targetTersorot) {
                calon.classList.add('wisma-preview-target');
                targetPratinjau = calon;
            }
        });

        btn.addEventListener('mouseleave', bersihkanPratinjau);
        btn.addEventListener('focus', function () {
            if (idx === indeksSekarang) return;

            bersihkanPratinjau();
            const calon = cariTarget(langkahAktif[idx] && langkahAktif[idx].selector);
            if (calon && calon !== targetTersorot) {
                calon.classList.add('wisma-preview-target');
                targetPratinjau = calon;
            }
        });
        btn.addEventListener('blur', bersihkanPratinjau);
        btn.addEventListener('click', function () {
            bersihkanPratinjau();
            tampilkanLangkah(idx);
        });

        return btn;
    }

    function tampilkanLangkah(indeks) {
        if (!langkahAktif.length) return;

        indeksSekarang = Math.max(0, Math.min(indeks, langkahAktif.length - 1));
        const step = langkahAktif[indeksSekarang];
        bersihkanSorotan();

        const target = cariTarget(step.selector);
        if (target) {
            target.scrollIntoView({
                behavior: kurangiGerak() ? 'auto' : 'smooth',
                block: 'center',
                inline: 'nearest',
            });
            target.classList.add('wisma-spotlight-target');
            targetTersorot = target;
        }

        if (!kartu) {
            kartu = document.createElement('aside');
            kartu.className = 'wisma-coachmark';
            kartu.setAttribute('role', 'dialog');
            kartu.setAttribute('aria-modal', 'true');
            kartu.setAttribute('aria-label', 'Panduan interaktif Wisma');
            kartu.tabIndex = -1;
            document.body.appendChild(kartu);

            kartu.addEventListener('keydown', function (e) {
                if (e.key === 'Tab') {
                    const fokus = Array.from(kartu.querySelectorAll('button:not([disabled])'));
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
        }

        kartu.replaceChildren();

        const atas = buat('div', 'wisma-coachmark__atas');

        const slot = buat('button', 'wisma-coachmark__slot');
        slot.type = 'button';
        slot.title = 'Klik Wisma untuk mencoba ekspresi lain';
        slot.setAttribute('aria-label', 'Ganti ekspresi animasi Wisma');
        atas.appendChild(slot);

        const isi = buat('div', 'wisma-coachmark__isi');
        isi.setAttribute('aria-live', 'polite');
        isi.appendChild(buat('div', 'wisma-coachmark__langkah', 'Langkah ' + (indeksSekarang + 1) + ' dari ' + langkahAktif.length));
        isi.appendChild(buat('div', 'wisma-coachmark__judul', step.title));
        isi.appendChild(buat('p', 'wisma-coachmark__teks', step.instruction));
        atas.appendChild(isi);

        const tutup = buat('button', 'wisma-coachmark__tutup', '\u00d7');
        tutup.type = 'button';
        tutup.setAttribute('aria-label', 'Tutup panduan');
        tutup.addEventListener('click', function () { tutupTur(true); });
        atas.appendChild(tutup);

        kartu.appendChild(atas);

        kartu.appendChild(buat('div', 'wisma-coachmark__petunjuk', 'Klik langkah untuk pindah. Arahkan kursor untuk melihat lokasinya lebih dulu.'));

        const daftarLangkah = buat('div', 'wisma-coachmark__steps');
        daftarLangkah.setAttribute('aria-label', 'Pilih langkah panduan');
        langkahAktif.forEach(function (s, idx) {
            daftarLangkah.appendChild(tombolLangkah(s, idx));
        });
        kartu.appendChild(daftarLangkah);

        const kaki = buat('div', 'wisma-coachmark__kaki');

        const lewati = buat('button', 'wisma-coachmark__lewati', 'Lewati');
        lewati.type = 'button';
        lewati.addEventListener('click', function () { tutupTur(true); });
        kaki.appendChild(lewati);

        const navigasi = buat('div', 'wisma-coachmark__navigasi');

        if (indeksSekarang > 0) {
            const kembali = buat('button', 'wisma-coachmark__kembali', 'Sebelumnya');
            kembali.type = 'button';
            kembali.addEventListener('click', function () {
                bersihkanPratinjau();
                tampilkanLangkah(indeksSekarang - 1);
            });
            navigasi.appendChild(kembali);
        }

        const lanjut = buat('button', 'wisma-coachmark__lanjut', indeksSekarang === langkahAktif.length - 1 ? 'Selesai' : 'Lanjut');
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

        const keadaan = step.wismaState || SIKLUS[indeksSekarang % SIKLUS.length];
        terapkanWisma(slot, keadaan);

        slot.addEventListener('click', function () {
            const sekarang = slot.dataset.wismaKeadaan || keadaan;
            const posisi = SIKLUS.indexOf(sekarang);
            const berikut = SIKLUS[(posisi + 1) % SIKLUS.length];
            terapkanWisma(slot, berikut);
        });

        kartu.focus({ preventScroll: true });
        window.requestAnimationFrame(function () { posisikanKartu(target); });
    }

    /* ---------- Langkah khusus halaman Wilayah ---------- */

    function langkahWilayah(peran) {
        const modeDaftar = !!cariTarget('.fi-ta-table');
        const admin = peran === 'ADMIN';

        if (modeDaftar) {
            return [
                {
                    selector: '[data-hint-target="wilayah-mode-toggle"]',
                    shortLabel: '2 Mode',
                    title: 'Pindah antara Bagan Struktur dan Daftar',
                    instruction: 'Mode Daftar cocok untuk mencari satu wilayah dengan cepat. Pindah ke Bagan Struktur bila ingin memeriksa susunan cabang.',
                    wismaState: 'peek',
                },
                {
                    selector: '.fi-ta-header-toolbar',
                    shortLabel: 'Cari & Saring',
                    title: 'Cari Nama atau Saring Satu Jenjang',
                    instruction: 'Ketik nama Dusun, RW, RT, atau Dasawisma, lalu buka saringan Jenjang untuk mempersempit baris.',
                    wismaState: 'thinking',
                },
                {
                    selector: '.fi-ta-table',
                    shortLabel: admin ? '+ Bawahan & Ubah' : 'Daftar Binaan',
                    title: admin ? 'Tambah Bawahan Langsung dari Daftar' : 'Daftar Wilayah Binaan',
                    instruction: admin
                        ? 'Tekan + Bawahan pada baris induk untuk menambah cabang tanpa kembali ke Bagan Struktur. Tekan Ubah untuk memperbaiki nama.'
                        : 'Mode ini hanya baca untuk Pengurus PKK. Tekan satu baris untuk memeriksa wilayah binaan tanpa mengubah susunannya.',
                    wismaState: 'celebrate',
                },
            ];
        }

        return [
            {
                selector: '[data-hint-target="wilayah-mode-toggle"]',
                shortLabel: '2 Mode',
                title: 'Pilih Bagan Struktur atau Daftar',
                instruction: 'Bagan Struktur memperlihatkan Desa, Dusun, RW, RT, sampai Dasawisma. Mode Daftar memudahkan pencarian cepat.',
                wismaState: 'wave',
            },
            {
                selector: '[data-hint-target="wilayah-bagan-filter"]',
                shortLabel: 'Cari & Cek Kosong',
                title: 'Temukan Cabang Kosong dengan Cepat',
                instruction: 'Ketik nama wilayah untuk menyaring bagan, atau nyalakan "Hanya yang belum lengkap" agar cabang bertanda kuning langsung terlihat.',
                wismaState: 'peek',
            },
            {
                selector: '.pohon-wilayah',
                shortLabel: admin ? 'Tambah Bawahan' : 'Periksa Cabang',
                title: admin ? 'Susun Cabang di Bawah Induknya' : 'Periksa Kelengkapan Wilayah Binaan',
                instruction: admin
                    ? 'Tekan + Tambah bawahan pada baris induk. Kolom jenjang dan wilayah induk sudah terisi otomatis.'
                    : 'Buka tiap cabang untuk melihat jumlah RT dan Dasawisma yang sudah tercatat di wilayah binaan Anda.',
                wismaState: admin ? 'attention' : 'celebrate',
            },
        ];
    }

    /* ---------- Sambutan pertama ---------- */

    function bukaSambutan(kunci, paksa) {
        const modal = modalSambutan();
        if (!modal) return;

        const kunciAman = kunci || modal.dataset.kunci || modal.dataset.role;
        if (!paksa && sudahSelesai(kunciAman)) return;

        fokusSebelumnya = document.activeElement;
        modal.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';

        const fokus = modal.querySelector('[data-sambutan-fokus]') || modal.querySelector('button');
        if (fokus) window.requestAnimationFrame(function () { fokus.focus({ preventScroll: true }); });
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

    window.WismaPanduan = {
        tunjukkan: function () {
            const data = bacaData('wisma-langkah-data');
            if (!data) return;

            this.start(data.langkah || [], data.peran, data.kunci);
        },

        start: function (steps, peran, kunci) {
            tutupSambutan(true);
            kunciPeran = kunci || peran || null;
            fokusSebelumnya = document.activeElement;

            const diWilayah = !!cariTarget('[data-hint-target="wilayah-mode-toggle"]');
            const dipakai = diWilayah ? langkahWilayah(peran) : steps;

            if (!Array.isArray(dipakai) || !dipakai.length) {
                fokusSebelumnya = null;
                return;
            }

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

    document.addEventListener('livewire:navigated', function () {
        if (langkahAktif.length) tutupTur(false);
        pasangPenghematGerak();
    });

    /* Tombol di dalam modal sambutan memakai data-* agar tidak perlu skrip
       sebaris dan aman terhadap kutip pada teks. */
    document.addEventListener('click', function (e) {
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

        /* Tombol di kaki modal Panduan: tutup modal Filament lebih dulu, lalu
           buka tur. Jeda kecil memberi waktu tirai modal memudar. */
        const tunjukkan = e.target.closest('[data-wisma-tunjukkan]');

        if (tunjukkan) {
            window.setTimeout(function () {
                window.WismaPanduan.tunjukkan();
            }, 160);
            return;
        }

        const sambutan = e.target.closest('[data-wisma-sambutan]');

        if (sambutan) {
            window.setTimeout(function () {
                window.WismaPanduan.openOnboarding(sambutan.dataset.wismaSambutan, true);
            }, 160);
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        pasangPenghematGerak();

        const modal = modalSambutan();
        if (modal && modal.dataset.buka === '1') {
            bukaSambutan(modal.dataset.kunci, false);
        }
    });
})();
