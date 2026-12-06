<?php

namespace App\Filament\Pages;

use App\Models\Riwayat;
use App\Models\Wilayah;
use App\Services\EksporWorkbookService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class EksporWorkbook extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?string $navigationLabel = 'Ekspor workbook';

    protected static string | \UnitEnum | null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Ekspor workbook resmi';

    protected static ?string $slug = 'ekspor';

    protected string $view = 'filament.pages.ekspor-workbook';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->adalahPengurus();
    }

    public static function canView(): bool
    {
        return static::canAccess();
    }

    public function getSubheading(): ?string
    {
        return 'Membuat berkas Excel 31 sheet dari data yang tersimpan, tanpa mengubah templat aslinya.';
    }

    /** @return Collection<int, Wilayah> */
    public function getDaftarDasawisma(): Collection
    {
        $query = Wilayah::query()->where('tingkat', 'DASAWISMA');
        $daftar = auth()->user()?->idDasawismaTerlihat();

        if ($daftar !== null) {
            $query->whereKey($daftar);
        }

        return $query->orderBy('nama')->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduh')
                ->label('Unduh Workbook (.xlsx)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->schema([
                    Select::make('wilayah_id')
                        ->label('Kelompok Dasawisma')
                        ->options(fn (): array => $this->getDaftarDasawisma()
                            ->mapWithKeys(fn (Wilayah $w) => [$w->id => $w->namaLengkap()])
                            ->all())
                        ->searchable()
                        ->required()
                        ->helperText('Satu workbook berisi satu kelompok Dasawisma beserta rekap jenjang di atasnya.'),

                    DatePicker::make('tanggal')
                        ->label('Tanggal acuan rekap')
                        ->default(now())
                        ->required()
                        ->maxDate(now())
                        ->displayFormat('d/m/Y')
                        ->helperText('Dipakai menghitung balita, usia subur, lanjut usia, dan status kehamilan.'),
                ])
                ->action(function (array $data) {
                    $wilayah = Wilayah::find($data['wilayah_id']);

                    if ($wilayah && ! auth()->user()?->bolehMelihatDasawisma($wilayah->id)) {
                        Notification::make()
                            ->danger()
                            ->title('Wilayah di luar tanggung jawab Anda')
                            ->body('Pilih kelompok Dasawisma yang berada di lingkup wilayah Anda.')
                            ->send();

                        return null;
                    }

                    if (! $wilayah || $wilayah->tingkat !== 'DASAWISMA') {
                        Notification::make()
                            ->danger()
                            ->title('Kelompok Dasawisma belum dipilih')
                            ->body('Workbook resmi disusun per kelompok Dasawisma.')
                            ->send();

                        return null;
                    }

                    $acuan = Carbon::parse($data['tanggal']);
                    $berkas = app(EksporWorkbookService::class)->buatWorkbook($wilayah, $acuan);

                    Riwayat::catat(
                        'Unduh workbook Excel',
                        'ekspor',
                        $wilayah->id,
                        $wilayah->namaLengkap() . ' per ' . $acuan->format('d-m-Y')
                    );

                    Notification::make()
                        ->success()
                        ->title('Workbook sedang diunduh')
                        ->body($wilayah->namaLengkap() . ' per ' . $acuan->format('d/m/Y'))
                        ->send();

                    return response()->download(
                        $berkas,
                        'workbook-dasawisma-' . str($wilayah->nama)->slug('-') . '-' . $acuan->format('Y-m-d') . '.xlsx'
                    )->deleteFileAfterSend(true);
                }),
        ];
    }
}
