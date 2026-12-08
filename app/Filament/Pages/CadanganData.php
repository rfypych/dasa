<?php

namespace App\Filament\Pages;

use App\Exceptions\CadanganTidakSahException;
use App\Models\Riwayat;
use App\Services\CadanganDataService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Cadangan dan pemulihan data lewat aplikasi.
 *
 * Hanya Admin Desa yang boleh membuka halaman ini: pemulihan mengganti
 * seluruh data pendataan, dan berkas cadangan memuat data pribadi warga.
 */
class CadanganData extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static ?string $navigationLabel = 'Cadangan & pulihkan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Cadangan & pulihkan data';

    protected static ?string $slug = 'cadangan';

    protected string $view = 'filament.pages.cadangan-data';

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
        return 'Menyimpan salinan data ke berkas SQL, dan memulihkannya kembali bila data rusak atau hilang.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduh')
                ->label('Unduh cadangan')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(function () {
                    $layanan = app(CadanganDataService::class);
                    $berkas = tempnam(sys_get_temp_dir(), 'dasa-cadangan-');

                    if ($berkas === false || file_put_contents($berkas, $layanan->buat()) === false) {
                        Notification::make()
                            ->danger()
                            ->title('Cadangan gagal dibuat')
                            ->body('Folder sementara di server tidak dapat ditulis. Hubungi pengelola server.')
                            ->send();

                        return null;
                    }

                    Riwayat::catat('Unduh cadangan data', 'cadangan', null, $layanan->namaBerkas());

                    Notification::make()
                        ->success()
                        ->title('Cadangan sedang diunduh')
                        ->body('Simpan berkas .sql di tempat aman dan jangan diubah isinya.')
                        ->send();

                    return response()
                        ->download($berkas, $layanan->namaBerkas(), ['Content-Type' => 'application/sql'])
                        ->deleteFileAfterSend(true);
                }),

            Action::make('pulihkan')
                ->label('Pulihkan dari cadangan')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('danger')
                ->schema([
                    FileUpload::make('berkas')
                        ->label('Berkas cadangan (.sql)')
                        ->acceptedFileTypes([
                            'application/sql',
                            'application/x-sql',
                            'application/octet-stream',
                            'text/plain',
                        ])
                        ->maxSize(20480)
                        ->storeFiles(false)
                        ->required()
                        ->helperText('Pilih berkas .sql yang diunduh dari halaman ini. Berkas yang rusak atau diubah akan ditolak.'),
                ])
                ->modalHeading('Pulihkan data dari cadangan?')
                ->modalDescription('Seluruh data pendataan yang ada sekarang akan diganti dengan isi cadangan. Akun pengguna dan riwayat perubahan tidak berubah.')
                ->modalSubmitActionLabel('Pulihkan sekarang')
                ->action(function (array $data): void {
                    $berkas = $data['berkas'] ?? null;
                    $jalur = is_string($berkas) ? $berkas : $berkas?->getRealPath();

                    if (! $jalur || ! is_readable($jalur)) {
                        Notification::make()
                            ->danger()
                            ->title('Berkas cadangan tidak terbaca')
                            ->body('Pilih ulang berkas .sql yang akan dipulihkan.')
                            ->send();

                        return;
                    }

                    try {
                        $hasil = app(CadanganDataService::class)->pulihkan((string) file_get_contents($jalur));
                    } catch (CadanganTidakSahException $e) {
                        Notification::make()
                            ->danger()
                            ->title('Cadangan tidak dapat dipulihkan')
                            ->body($e->getMessage().' Data saat ini tidak berubah.')
                            ->persistent()
                            ->send();

                        return;
                    } catch (\Throwable $e) {
                        report($e);

                        Notification::make()
                            ->danger()
                            ->title('Pemulihan gagal')
                            ->body('Terjadi kesalahan saat memulihkan. Seluruh data lama tetap seperti semula.')
                            ->persistent()
                            ->send();

                        return;
                    }

                    Riwayat::catat(
                        'Pulihkan data dari cadangan',
                        'cadangan',
                        null,
                        $hasil['total'].' baris'
                    );

                    Notification::make()
                        ->success()
                        ->title('Data berhasil dipulihkan')
                        ->body($hasil['total'].' baris dimuat dari cadangan. Muat ulang halaman untuk melihat data terbaru.')
                        ->send();
                }),
        ];
    }
}
