// ============================================================================
// PENGATURAN VIDEO - satu-satunya file yang perlu diubah untuk menyesuaikan teks.
// File ini juga dibaca scripts/make_words.mjs dan scripts/transcribe.mjs.
// Gambar 12 gaya selalu urut seperti di bawah; yang bisa diganti hanya nama tampilan + cara ucapnya.
// ============================================================================
export const CONFIG = {
	// Adegan yang digambar di 12 gaya: 'bulan' (Clawd mendarat di bulan) atau 'roket' (Clawd meluncur naik roket).
	// Adegan baru bisa dibuat - lihat references/adegan-baru.md
	adegan: 'bulan',

	// Bahasa VO untuk transkrip whisper: 'id' (Indonesia), 'en' (Inggris), 'ms', 'es', dst.
	bahasa: 'id',

	// Judul di atas. Angka di awal judul1 otomatis berdenyut saat angka itu diucapkan.
	judul1: '12 Gaya Animasi',
	judul2: 'pakai',
	judulMerek: 'Claude', // tampil serif miring + bintang berputar
	judul3: '(Biar Viral)',

	// 12 gaya (urutan TETAP = urutan gambar). nama = teks di layar; ucap = awal kata yang terdengar di VO
	// (huruf kecil, beberapa variasi ejaan whisper). Contoh Inggris: {nama: 'Stick Figure', ucap: ['stick']}.
	gaya: [
		{nama: 'Pixel Art', ucap: ['pixel', 'piksel']},
		{nama: 'Garis Stik', ucap: ['garis', 'stick', 'stik']},
		{nama: 'Kertas Potong', ucap: ['kertas', 'paper', 'cut']},
		{nama: 'Wayang Kulit', ucap: ['wayang', 'wajang', 'shadow', 'puppet']},
		{nama: 'Papan Tulis', ucap: ['papan', 'chalk', 'black', 'white']},
		{nama: 'Diorama Kardus', ucap: ['diorama', 'kardus', 'cardboard']},
		{nama: 'Komik', ucap: ['komik', 'comic']},
		{nama: 'Neon', ucap: ['neon', 'nion']},
		{nama: 'Cat Air', ucap: ['cat', 'water', 'watercolor']},
		{nama: 'Plastisin', ucap: ['plast', 'plas', 'clay', 'claymation']},
		{nama: 'Isometrik', ucap: ['isomet', 'iso']},
		{nama: 'Film Bisu', ucap: ['film', 'filem', 'silent']},
	],

	// Penutup (layar gelap). Kata bertanda *bintang* tampil serif miring koral.
	ctaBaris1: 'Mau *prompt*',
	ctaBaris2: 'semua gayanya?',
	ctaAjak: 'Komen', // kata ajakan di atas kata kunci
	ctaKata: 'MAU', // kata kunci besar (ditampilkan dengan tanda kutip)
	ctaTutup: 'nanti aku kirim',

	// Kata penanda waktu di VO (awal kata, huruf kecil). Kalau tidak ketemu, waktu diperkirakan otomatis.
	penanda: {
		montase: ['12', 'dua', 'twelve'], // saat angka diucapkan -> kartu berganti cepat 12 gaya
		mozaik: ['semua', 'all', 'every'], // "semuanya" -> mozaik 3x4
		merek: ['claude', 'cloud', 'klod', 'clod', 'claud', 'kloud', 'clot'], // nama merek -> kilau di judul
		cta: ['mau', 'mao', 'want', 'pengen', 'ingin'], // awal penutup
		ajak: ['komen', 'koment', 'comment', 'ketik', 'tulis', 'type'], // kata ajakan
		kata: ['mau', 'mao'], // kata kunci CTA yang diucapkan (samakan dengan ctaKata)
	},
};
