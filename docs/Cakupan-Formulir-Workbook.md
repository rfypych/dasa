# Cakupan Isian Formulir dan Workbook Resmi

Dokumen ini memetakan setiap isian pada sheet formulir workbook `docs/kolom dasawisma.xlsx` ke data yang disimpan aplikasi dan ke sel tempat nilainya ditulis saat ekspor. Dipakai untuk memeriksa apakah ada bagian formulir yang belum tertampung.

Berkas acuan: `docs/kolom dasawisma.xlsx` (31 sheet, tidak diubah oleh aplikasi).
Templat ekspor: `storage/app/templat/kolom-dasawisma.xlsx` (salinan berkas acuan).

## 1. Susunan workbook

| Kelompok | Jumlah | Sheet |
|---|---|---|
| Formulir keluarga | 6 | `data warga`, `kegiatan warga`, `data keluarga`, `hatinya pkk`, `industri rumah tangga`, `catatan keluarga` |
| Rekap data dan kegiatan warga | 5 | Dasawisma, RT, RW, Dusun, Desa |
| Rekap ibu hamil dan kematian | 5 | Dasawisma, RT, RW, Dusun, Desa |
| Cara pengisian | 15 | Satu atau dua lembar per topik di atas |
| **Total** | **31** | |

Semua sheet cara pengisian disalin apa adanya. Formulir dan rekap diisi dari basis data; tidak ada angka rekap yang diketik manual.

## 2. Sheet `data warga` (Lampiran 4.14.1a)

Sheet ini berisi data satu warga. Aplikasi mengisinya dengan anggota pertama keluarga (biasanya kepala keluarga). Data anggota lain tetap tersimpan di aplikasi dan muncul pada `data keluarga` serta `catatan keluarga`, tetapi butir 14 sampai 20 tidak punya kolom di dua sheet itu.

| Butir | Isian | Disimpan di | Ditulis ke |
|---|---|---|---|
| — | Dasa Wisma | `wilayah.nama` | B5 |
| — | Nama kepala rumah tangga | `keluarga.nama_kepala` | B6 |
| 1 | Nomor registrasi | `anggota.no_registrasi` | B7 |
| 2 | No. KTP/KK | `anggota.nik` | B8 |
| 3 | Nama | `anggota.nama` | B9 |
| 4 | Jabatan dalam PKK | `anggota.jabatan_pkk` | B10 |
| 5 | Jenis kelamin | `anggota.jenis_kelamin` | B11/C11 |
| 6 | Tempat lahir | `anggota.tempat_lahir` | B12 |
| 7 | Tanggal lahir dan umur | `anggota.tanggal_lahir` + hitungan | B13 |
| 8 | Status perkawinan | `anggota.status_perkawinan` | B14–E14 (Cerai Hidup dan Cerai Mati sama-sama Janda/Duda) |
| 9 | Status dalam keluarga | `anggota.status_dalam_keluarga` | B15/C15 |
| 10 | Agama | `anggota.agama` | B16–C17; pilihan Lainnya mencentang B18 |
| 11 | Alamat | `anggota.alamat` atau `keluarga.alamat`; desa/kec/kab/prov dari `pengaturan` | B19–B21 |
| 12 | Pendidikan | `anggota.pendidikan` | B22–E24 (Belum Sekolah dan Tidak Sekolah mencentang kolom Tidak Tamat SD) |
| 13 | Pekerjaan | `anggota.pekerjaan` (teks bebas) | B25–C26; nilai di luar daftar ditulis di D26 sebagai Lainnya |
| 14 | Akseptor KB dan jenisnya | `anggota.akseptor_kb`, `anggota.jenis_kb` | B27/C27 |
| 15 | Aktif Posyandu dan frekuensi | `anggota.ikut_posyandu`, `anggota.frekuensi_posyandu` | B28/C28 |
| 16 | Program Bina Keluarga Balita | `anggota.ikut_bkb` | B29/C29 |
| 17 | Memiliki tabungan | `anggota.punya_tabungan` | B31/C31 |
| 18 | Kelompok belajar dan jenisnya | `anggota.ikut_kelompok_belajar`, `anggota.jenis_kelompok_belajar` | B32/C32; Paket A/B/C/KF mencentang B33–E33 |
| 19 | PAUD/sejenis | `anggota.ikut_paud` | B34/C34 |
| 20 | Kegiatan koperasi dan jenisnya | `anggota.ikut_koperasi`, `anggota.jenis_koperasi` | B35/C35 |

## 3. Sheet `kegiatan warga` (Lampiran 4.14.1b)

Tujuh kegiatan pada templat sama dengan konstanta `Anggota::KEGIATAN`. Setiap baris berisi Y/T di kolom C dan keterangan di kolom D.

| Baris | Kegiatan | Disimpan di |
|---|---|---|
| 5 | Penghayatan dan Pengamalan Pancasila | `kegiatan_anggota.kegiatan` + `ikut` + `keterangan` |
| 6 | Kerjabakti | idem |
| 7 | Rukun Kematian | idem |
| 8 | Kegiatan Keagamaan | idem |
| 9 | Jimpitan | idem |
| 10 | Arisan | idem |
| 11 | Lain Lain | idem |

## 4. Sheet `data keluarga` (Lampiran 4.14.2a)

| Butir | Isian | Disimpan di / dihitung dari | Ditulis ke |
|---|---|---|---|
| — | Dasa Wisma, RT, RW, Desa, Kab | `wilayah` + `pengaturan` | A6–A9 |
| — | Nama kepala rumah tangga | `keluarga.nama_kepala` | D11 |
| — | Jumlah anggota, laki-laki, perempuan | hitungan anggota | D12, E13, E14 |
| 1 | Jumlah KK dalam rumah | `keluarga.jumlah_kk` (bawaan 1) | D16 |
| 2a | Balita | anggota berumur di bawah 5 tahun | B18 |
| 2b | Pasangan Usia Subur | rumah dengan perempuan kawin 15–49 tahun | D18 |
| 2c | Wanita Usia Subur | perempuan 14–50 tahun | F18 |
| 2d | 3 Buta | umur di atas 13 tahun dengan pendidikan Buta Huruf/Tidak Sekolah/Belum Sekolah | H18 |
| 2e | Ibu hamil | `StatusKehamilan` pada tanggal acuan | A19 |
| 2f | Ibu menyusui | `StatusKehamilan` | D19 |
| 2g | Lansia | umur 60 tahun ke atas | F19 |
| — | Tabel anggota (7 baris templat) | `anggota` | A24–J30 |
| 3 | Makanan pokok | `keluarga.makanan_pokok` | E33/G33 |
| 4 | MCK dan septic tank, jumlah | `keluarga.punya_jamban`, `keluarga.jumlah_jamban` | E34/G34, J34 |
| 5 | Sumber air | `keluarga.sumber_air` | E35/G35/I35/K35 |
| 6 | Tempat pembuangan sampah | `keluarga.tempat_sampah` | E36/G36 |
| 7 | SPAL dan penyerapan air | `keluarga.saluran_air_limbah` | E37/G37 |
| 8 | Kriteria rumah | `keluarga.kriteria_rumah` | E38/G38 |
| 9 | UP2K dan jenis usaha | `keluarga.ikut_up2k`, `keluarga.jenis_usaha_up2k` | E39/G39 |
| 10 | Usaha kesehatan lingkungan | `keluarga.usaha_kesehatan_lingkungan` | E40/G40 |

Catatan: `keluarga.jenis_jamban` disimpan dan ditampilkan di aplikasi, tetapi templat tidak menyediakan kolom khusus untuk jenis jamban (hanya Ya/Tidak dan jumlah).

## 5. Sheet `hatinya pkk` (Lampiran 4.14.2b) dan `industri rumah tangga` (4.14.2c)

| Kolom | Isian | Disimpan di |
|---|---|---|
| A | Nomor urut | dihitung saat ekspor |
| B | Kategori | `hatinya_pkk.kategori` / `industri_rumah_tangga.kategori` |
| C | Komoditi | `.komoditi` |
| D | Jumlah / volume | `.jumlah` |

Templat menyediakan 10 baris data (baris 7–16). Aplikasi menerima lebih dari 10 baris, tetapi ekspor hanya menulis 10 baris pertama karena baris 17 pada templat berisi catatan kategori.

## 6. Sheet `catatan keluarga` (Lampiran 4.15)

| Bagian | Isian | Disimpan di / dihitung dari |
|---|---|---|
| Catatan keluarga dari | Nama kepala rumah tangga | `keluarga.nama_kepala` |
| Anggota kelompok Dasawisma | Nama kelompok | `wilayah.nama` |
| Tahun | Tahun tanggal acuan | tanggal ekspor |
| Kriteria rumah | Layak/Tidak layak huni | `keluarga.kriteria_rumah` |
| Jamban keluarga | Ada/Tidak, jumlah | `keluarga.punya_jamban`, `keluarga.jumlah_jamban` |
| Sumber air | PDAM/Sumur/Lainnya | `keluarga.sumber_air` |
| Tempat sampah | Ada/Tidak | `keluarga.tempat_sampah` |
| Kolom 2–9 | Nama, status kawin, L/P, tempat lahir, tanggal lahir/umur, agama, pendidikan, pekerjaan | `anggota` |
| Kolom 10 | Berkebutuhan khusus | `anggota.berkebutuhan_khusus` |
| Kolom 11 | Penghayatan dan Pengamalan Pancasila | kegiatan anggota |
| Kolom 12 | Gotong Royong | kegiatan Kerjabakti |
| Kolom 13 | Pendidikan dan Keterampilan | `anggota.ikut_kelompok_belajar` |
| Kolom 14 | Pengembangan Kehidupan Berkoperasi | `anggota.ikut_koperasi` |
| Kolom 15 | Pangan | `anggota.ikut_pangan` |
| Kolom 16 | Sandang | `anggota.ikut_sandang` |
| Kolom 17 | Kesehatan | `anggota.ikut_posyandu` |
| Kolom 18 | Perencanaan Sehat | `anggota.ikut_perencanaan_sehat` |
| Kolom 19 | Keterangan | Rukun Kematian, Keagamaan, Jimpitan, Arisan, Lain Lain yang diikuti |

## 7. Sheet rekap

Angka rekap dihitung ulang setiap kali diminta, bukan disimpan. Definisi mengikuti sheet cara pengisian:

- Balita: di bawah 5 tahun.
- WUS: perempuan 14–50 tahun.
- PUS: rumah dengan perempuan kawin 15–49 tahun.
- Lansia: 60 tahun ke atas.
- 3 Buta: umur di atas 13 tahun dengan pendidikan Buta Huruf/Tidak Sekolah/Belum Sekolah (cara pengisian tidak menyebut penandanya).
- Berkebutuhan khusus: jumlah anggota dengan `berkebutuhan_khusus`.

Kolom yang terisi pada rekap data dan kegiatan warga:

| Kolom | Isi | Sumber |
|---|---|---|
| Jumlah RT/RW/Dasawisma | hitungan wilayah | `wilayah` |
| JML KRT | jumlah rumah tangga (baris keluarga) | `jumlah_krt` (juga tampil di halaman rekap) |
| JML KK | jumlah KK | `jumlah_kk` (dijumlah dari `keluarga.jumlah_kk`) |
| Anggota, L/P, balita L/P | hitungan anggota | `anggota` |
| PUS, WUS, ibu hamil, ibu menyusui, lansia | hitungan | `anggota` + `StatusKehamilan` |
| 3 Buta (L/P) | hitungan | `anggota.pendidikan` + umur |
| Berkebutuhan khusus | hitungan | `anggota.berkebutuhan_khusus` |
| Kriteria rumah, sampah, SPAL, MCK, sumber air, makanan pokok | hitungan keluarga | `keluarga` |
| UP2K, pekarangan, industri, kesling | hitungan keluarga | `keluarga` + `hatinya_pkk` + `industri_rumah_tangga` |

Kolom `BERKEBUTUHAN KHUSUS` ada pada rekap Dasawisma, RT, RW, dan Dusun. Templat rekap Desa tidak menyediakan kolom itu.

Rekap ibu hamil memakai peristiwa `HAMIL`, `MELAHIRKAN`, `NIFAS_SELESAI`, `KEMATIAN`, dan data kelahiran (jenis kelamin bayi, akte). Angka bulanan mengikuti bulan dan tahun tanggal acuan.

## 8. Batasan yang disengaja

1. **Satu sheet `data warga` per berkas.** Templat resmi hanya punya satu sheet ini, sehingga ekspor mengisinya dengan anggota pertama; sheet `kegiatan warga` mengikuti anggota yang sama. Butir 14–20 anggota lain tidak muncul di workbook; isian itu tetap tersimpan dan dapat dilihat di aplikasi. Bentuk yang sama berlaku pada buku resmi: satu lembar data warga untuk satu warga.
2. **Tabel anggota `data keluarga` 7 baris.** Baris 31 pada templat berisi catatan kaki, jadi anggota ke-8 dan seterusnya tidak ditulis di tabel itu; semuanya tetap muncul di `catatan keluarga` dan dihitung pada rekap.
3. **Hatinya PKK dan industri 10 baris.** Sesuai jumlah baris pada templat.
4. **Catatan keluarga 28 baris anggota.** Templat berhenti pada baris 42; anggota ke-29 dan seterusnya tetap tersimpan dan dihitung di rekap, tetapi tidak ditulis pada lembar itu.
5. **Rekap Desa tanpa kolom berkebutuhan khusus.** Mengikuti templat resmi.
6. **Jenis jamban tidak diekspor.** Templat tidak menyediakan kolomnya.

## 9. Uji yang menjaga cakupan

`tests/Feature/EksporWorkbookTest.php` memeriksa:

- jumlah dan urutan 31 sheet sama dengan templat;
- jumlah KK, jenis usaha UP2K, status perkawinan Cerai Hidup, agama Lainnya, pendidikan Belum Sekolah, Paket B, berkebutuhan khusus, dan tiga kegiatan PKK tambahan benar-benar tertulis di sel yang tepat;
- workbook dapat diunduh oleh admin.
