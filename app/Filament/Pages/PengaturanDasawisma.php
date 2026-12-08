<?php

namespace App\Filament\Pages;

use App\Models\Pengaturan;
use App\Models\Periode;
use App\Models\Riwayat;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PengaturanDasawisma extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan';

    protected static string | \UnitEnum | null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Pengaturan desa';

    protected static ?string $slug = 'pengaturan';

    protected string $view = 'filament.pages.pengaturan-dasawisma';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->adalahAdmin();
    }

    public static function canView(): bool
    {
        return static::canAccess();
    }

    public function getSubheading(): ?string
    {
        return 'Identitas desa, periode pendataan, dan riwayat perubahan.';
    }

    /** @return array<string, string|null> */
    public function getIdentitas(): array
    {
        return [
            'nama_aplikasi' => Pengaturan::ambil('nama_aplikasi', 'Pendataan Dasawisma'),
            'nama_desa' => Pengaturan::ambil('nama_desa', ''),
            'kecamatan' => Pengaturan::ambil('kecamatan', ''),
            'kabupaten' => Pengaturan::ambil('kabupaten', ''),
            'provinsi' => Pengaturan::ambil('provinsi', ''),
            'nama_ketua_pkk' => Pengaturan::ambil('nama_ketua_pkk', ''),
            'nama_kepala_desa' => Pengaturan::ambil('nama_kepala_desa', ''),
            'kontak_admin' => Pengaturan::ambil('kontak_admin', ''),
        ];
    }

    /** @return Collection<int, Periode> */
    public function getDaftarPeriode(): Collection
    {
        return Periode::orderByDesc('id')->get();
    }

    /** @return Collection<int, Riwayat> */
    public function getRiwayatTerakhir(): Collection
    {
        return Riwayat::with('pengguna')->orderByDesc('id')->limit(20)->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('identitas')
                ->label('Ubah identitas desa')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->schema([
                    TextInput::make('nama_aplikasi')
                        ->label('Nama aplikasi')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('nama_desa')
                        ->label('Nama desa')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('kecamatan')->label('Kecamatan')->maxLength(100),
                    TextInput::make('kabupaten')->label('Kabupaten')->maxLength(100),
                    TextInput::make('provinsi')->label('Provinsi')->maxLength(100),
                    TextInput::make('nama_ketua_pkk')->label('Nama Ketua TP PKK')->maxLength(100),
                    TextInput::make('nama_kepala_desa')->label('Nama Kepala Desa')->maxLength(100),
                    TextInput::make('kontak_admin')
                        ->label('Kontak bantuan admin desa')
                        ->maxLength(100)
                        ->placeholder('Contoh: 0812-3456-7890')
                        ->helperText('Tampil di halaman masuk. Nomor telepon dapat langsung ditekan; alamat surel ditampilkan sebagai teks.'),
                ])
                ->fillForm(fn (): array => $this->getIdentitas())
                ->action(function (array $data): void {
                    foreach ($data as $kunci => $nilai) {
                        Pengaturan::simpan($kunci, $nilai);
                    }

                    Riwayat::catat('Ubah identitas desa', 'pengaturan');

                    Notification::make()
                        ->success()
                        ->title('Identitas desa sudah disimpan')
                        ->send();
                }),

            Action::make('cadangan')
                ->label('Unduh cadangan terbaru')
                ->icon(Heroicon::OutlinedCircleStack)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Berkas cadangan memuat seluruh data aplikasi. Cadangan dibuat otomatis setiap malam oleh server. Simpan unduhan di tempat yang aman.')
                ->action(function () {
                    $berkas = $this->berkasCadanganTerbaru();

                    // Pada pemasangan SQLite tanpa penjadwal, berkas basis data
                    // itu sendiri masih dapat diunduh sebagai cadangan.
                    if ($berkas === null && DB::connection()->getDriverName() === 'sqlite') {
                        $berkas = database_path('database.sqlite');
                    }

                    if ($berkas === null || ! is_file($berkas)) {
                        Notification::make()
                            ->warning()
                            ->title('Belum ada berkas cadangan')
                            ->body('Minta pengelola server menjalankan php artisan dasawisma:cadangan, lalu coba lagi.')
                            ->send();

                        return null;
                    }

                    Riwayat::catat('Unduh cadangan data', 'pengaturan');

                    return response()->download($berkas);
                }),

            Action::make('tambahPeriode')
                ->label('Buat Periode')
                ->icon(Heroicon::OutlinedPlus)
                ->color('gray')
                ->schema([
                    TextInput::make('nama')
                        ->label('Nama periode')
                        ->required()
                        ->maxLength(100)
                        ->helperText('Contoh: Pendataan Desember 2026.'),
                    DatePicker::make('tanggal_mulai')
                        ->label('Tanggal mulai')
                        ->displayFormat('d/m/Y'),
                    DatePicker::make('tanggal_selesai')
                        ->label('Tanggal selesai')
                        ->displayFormat('d/m/Y')
                        ->afterOrEqual('tanggal_mulai'),
                ])
                ->action(function (array $data): void {
                    $periode = Periode::create($data);
                    Riwayat::catat('Tambah periode', 'periode', $periode->id, $periode->nama);

                    Notification::make()
                        ->success()
                        ->title('Periode ' . $periode->nama . ' sudah ditambahkan')
                        ->send();
                }),
        ];
    }

    /** Berkas cadangan terbaru yang dibuat oleh penjadwal atau perintah artisan. */
    private function berkasCadanganTerbaru(): ?string
    {
        $daftar = glob(storage_path('app/cadangan/dasawisma-*')) ?: [];

        if ($daftar === []) {
            return null;
        }

        usort($daftar, fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        return $daftar[0];
    }

    public function kunciPeriode(int $id): void
    {
        $periode = Periode::find($id);
        if (! $periode) {
            return;
        }

        $periode->update(['terkunci' => true]);
        Riwayat::catat('Kunci periode', 'periode', $periode->id, $periode->nama);

        Notification::make()
            ->success()
            ->title('Periode ' . $periode->nama . ' dikunci')
            ->body('Data pada rentang tanggal periode ini tidak dapat diubah lagi.')
            ->send();
    }

    public function bukaPeriode(int $id): void
    {
        $periode = Periode::find($id);
        if (! $periode) {
            return;
        }

        $periode->update(['terkunci' => false]);
        Riwayat::catat('Buka kunci periode', 'periode', $periode->id, $periode->nama);

        Notification::make()
            ->success()
            ->title('Kunci periode ' . $periode->nama . ' dibuka')
            ->send();
    }
}
