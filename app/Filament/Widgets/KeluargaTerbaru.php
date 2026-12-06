<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Keluargas\KeluargaResource;
use App\Models\Keluarga;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Lima keluarga yang terakhir diperbarui. Tabel ini menjadi pintu cepat
 * untuk kembali ke data yang baru saja dikerjakan kader.
 */
class KeluargaTerbaru extends TableWidget
{
    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = ['default' => 'full'];

    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return auth()->check();
    }

    public function table(Table $table): Table
    {
        $query = Keluarga::query()
            ->with('dasawisma')
            ->withCount('anggota');

        $daftar = auth()->user()?->idDasawismaTerlihat();

        if ($daftar !== null) {
            $query->whereIn('dasawisma_id', $daftar);
        }

        return $table
            ->query($query->limit(5))
            ->heading('Keluarga terbaru')
            ->description('Lima keluarga yang terakhir diperbarui. Pilih satu baris untuk membuka rinciannya.')
            ->columns([
                TextColumn::make('nama_kepala')
                    ->label('Kepala keluarga')
                    ->weight('medium')
                    ->description(fn (Keluarga $record): string => 'KK ' . $record->no_kk)
                    ->wrap(),

                TextColumn::make('dasawisma.nama')
                    ->label('Dasawisma')
                    ->color('gray'),

                TextColumn::make('anggota_count')
                    ->label('Anggota'),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since()
                    ->color('gray'),
            ])
            ->defaultSort('updated_at', 'desc')
            ->paginated(false)
            ->stackedOnMobile()
            ->recordUrl(fn (Keluarga $record): string => KeluargaResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Belum ada keluarga terdata')
            ->emptyStateDescription('Mulai dari tombol “Tambah keluarga” di bagian atas dasbor.');
    }
}
