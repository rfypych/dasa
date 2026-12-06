<?php

namespace App\Filament\Resources\Keluargas\Pages;

use App\Filament\Resources\Keluargas\KeluargaResource;
use App\Models\Keluarga;
use App\Models\Riwayat;
use App\Services\EksporWorkbookService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ViewKeluarga extends ViewRecord
{
    protected static string $resource = KeluargaResource::class;

    public function getTitle(): string | Htmlable
    {
        /** @var Keluarga $keluarga */
        $keluarga = $this->getRecord();

        return 'Keluarga ' . $keluarga->nama_kepala;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Ubah data keluarga')
                ->visible(fn (Keluarga $record): bool => KeluargaResource::canEdit($record)),

            Action::make('arsipkan')
                ->label('Arsipkan')
                ->icon(Heroicon::OutlinedArchiveBox)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Arsipkan keluarga ini?')
                ->modalDescription('Keluarga tidak lagi dihitung dalam rekap. Datanya tetap tersimpan dan dapat dikembalikan oleh Pengurus.')
                ->visible(fn (Keluarga $record): bool => auth()->user()?->adalahPengurus()
                    && $record->status_data === 'TERDATA')
                ->action(function (Keluarga $record): void {
                    KeluargaResource::pastikanTidakTerkunci();
                    $record->update(['status_data' => 'ARSIP']);
                    Riwayat::catat('Arsipkan keluarga', 'keluarga', $record->id, $record->nama_kepala);

                    Notification::make()
                        ->success()
                        ->title('Keluarga sudah diarsipkan')
                        ->body($record->nama_kepala . ' tidak lagi dihitung dalam rekap.')
                        ->send();
                }),

            Action::make('kembalikan')
                ->label('Kembalikan dari arsip')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (Keluarga $record): bool => auth()->user()?->adalahPengurus()
                    && $record->status_data === 'ARSIP')
                ->action(function (Keluarga $record): void {
                    KeluargaResource::pastikanTidakTerkunci();
                    $record->update(['status_data' => 'TERDATA']);
                    Riwayat::catat('Kembalikan keluarga dari arsip', 'keluarga', $record->id, $record->nama_kepala);

                    Notification::make()
                        ->success()
                        ->title('Keluarga dikembalikan dari arsip')
                        ->body($record->nama_kepala . ' kembali dihitung dalam rekap.')
                        ->send();
                }),

            Action::make('unduh')
                ->label('Unduh Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(fn (Keluarga $record): bool => $record->dasawisma !== null)
                ->action(function (Keluarga $record) {
                    $berkas = app(EksporWorkbookService::class)->buatWorkbook($record->dasawisma, now(), $record);
                    Riwayat::catat('Unduh workbook keluarga', 'keluarga', $record->id, $record->nama_kepala);

                    return response()->download(
                        $berkas,
                        'workbook-keluarga-' . str($record->nama_kepala)->slug('-') . '-' . now()->format('Y-m-d') . '.xlsx'
                    )->deleteFileAfterSend(true);
                }),
        ];
    }
}
