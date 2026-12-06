// DIBUAT OTOMATIS oleh scripts/make_words.mjs dari public/captions.json + public/voice_final.wav.
// Boleh dikoreksi manual (detik). Menjalankan ulang script akan menimpa file ini.
export const VO_DUR = 18.886;
// montase = mulai ganti cepat 12 gaya | mozaik = mozaik 3x4 | merek = kilau nama merek di judul
// cta = mulai penutup gelap | ajak = kata ajakan | kata = kata kunci CTA | tutup = kalimat terakhir | end = akhir suara
export const W = {
	"montase": 1.18,
	"mozaik": 2.88,
	"merek": 4.12,
	"merekEnd": 4.54,
	"cta": 15.54,
	"ajak": 17.1,
	"kata": 17.36,
	"kataEnd": 17.87,
	"tutup": 17.87,
	"end": 18.89
};
// Detik saat tiap nama gaya mulai diucapkan (urut sama dengan CONFIG.gaya)
export const LIST = [4.66,5.56,6.56,7.56,8.46,9.46,10.68,11.34,12.06,12.99,13.73,14.64];
export const LIST_END = 15.39;
export const TOTAL = 19.5; // VO + 0.6 s tahan penutup
