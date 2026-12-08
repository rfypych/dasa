<?php

namespace App\Filament\Pages;

use App\Models\Keluarga;
use App\Models\Riwayat;
use App\Models\Wilayah;
use App\Services\EksporWorkbookService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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

    /**
     * Keluarga terdata pada satu kelompok Dasawisma, dipakai untuk mengisi
     * lembar formulir per keluarga di dalam workbook.
     *
     * @return array<int, string>
     */
    public function getDaftarKeluarga(?int $dasawismaId): array
    {
        if (! $dasawismaId || ! auth()->user()?->bolehMelihatDasawisma($dasawismaId)) {
            return [];
        }

        return Keluarga::query()
            ->where('dasawisma_id', $dasawismaId)
            ->where('status_data', 'TERDATA')
            ->orderBy('nama_kepala')
            ->pluck('nama_kepala', 'id')
            ->all();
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
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('keluarga_id', null))
                        ->helperText('Satu workbook berisi satu kelompok Dasawisma beserta rekap jenjang di atasnya.'),

                    Select::make('keluarga_id')
                        ->label('Keluarga untuk lembar formulir (opsional)')
                        ->options(fn (Get $get): array => $this->getDaftarKeluarga($get('wilayah_id')))
                        ->searchable()
                        ->placeholder('Keluarga pertama menurut abjad')
                        ->helperText('Enam lembar formulir berisi satu keluarga. Rekap tetap memuat seluruh kelompok. Kosongkan untuk memakai keluarga pertama menurut abjad.'),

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

                    $keluarga = null;

                    if (filled($data['keluarga_id'] ?? null)) {
                        $keluarga = Keluarga::find($data['keluarga_id']);

                        if (! $keluarga
                            || (int) $keluarga->dasawisma_id !== (int) $wilayah->id
                            || $keluarga->status_data !== 'TERDATA') {
                            Notification::make()
                                ->danger()
                                ->title('Keluarga tidak sesuai')
                                ->body('Pilih keluarga terdata yang berada di kelompok Dasawisma yang sama.')
                                ->send();

                            return null;
                        }
                    }

                    $acuan = Carbon::parse($data['tanggal']);
                    $berkas = app(EksporWorkbookService::class)->buatWorkbook($wilayah, $acuan, $keluarga);

                    Riwayat::catat(
                        'Unduh workbook Excel',
                        'ekspor',
                        $wilayah->id,
                        $wilayah->namaLengkap()
                            .' per '.$acuan->format('d-m-Y')
                            .($keluarga ? ' · formulir: '.$keluarga->nama_kepala : '')
                    );

                    Notification::make()
                        ->success()
                        ->title('Workbook sedang diunduh')
                        ->body(
                            $wilayah->namaLengkap()
                            .' per '.$acuan->format('d/m/Y')
                            .($keluarga ? ' · formulir '.$keluarga->nama_kepala : '')
                        )
                        ->send();

                    return response()->download(
                        $berkas,
                        'workbook-dasawisma-'.str($wilayah->nama)->slug('-').'-'.$acuan->format('Y-m-d').'.xlsx'
                    )->deleteFileAfterSend(true);
                }),
        ];
    }
}
