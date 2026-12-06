<?php

namespace App\Filament\Resources\Keluargas;

use App\Filament\Resources\Keluargas\Pages\CreateKeluarga;
use App\Filament\Resources\Keluargas\Pages\EditKeluarga;
use App\Filament\Resources\Keluargas\Pages\ListKeluargas;
use App\Filament\Resources\Keluargas\Pages\ViewKeluarga;
use App\Filament\Resources\Keluargas\Schemas\KeluargaForm;
use App\Filament\Resources\Keluargas\Schemas\KeluargaInfolist;
use App\Filament\Resources\Keluargas\Tables\KeluargasTable;
use App\Models\Keluarga;
use App\Models\Periode;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class KeluargaResource extends Resource
{
    protected static ?string $slug = 'keluarga';

    protected static ?string $model = Keluarga::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $recordTitleAttribute = 'nama_kepala';

    protected static ?string $navigationLabel = 'Keluarga';

    protected static ?string $modelLabel = 'keluarga';

    protected static ?string $pluralModelLabel = 'keluarga';

    protected static string | \UnitEnum | null $navigationGroup = 'Pendataan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return KeluargaForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return KeluargaInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KeluargasTable::configure($table);
    }

    /* ---------------- Cakupan dan kewenangan ---------------- */

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with('dasawisma.induk')
            ->withCount('anggota');
        $pengguna = auth()->user();
        $daftar = $pengguna?->idDasawismaTerlihat();

        if ($daftar !== null) {
            $query->whereIn('dasawisma_id', $daftar);
        }

        return $query;
    }

    public static function canViewAny(): bool
    {
        return auth()->check();
    }

    public static function canCreate(): bool
    {
        return auth()->check() && ! Periode::adaYangTerkunciUntuk(now());
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->check() && static::bolehMengakses($record);
    }

    public static function canDelete(Model $record): bool
    {
        // Keluarga tidak pernah dihapus permanen; yang tersedia adalah arsip.
        return false;
    }

    public static function bolehMengakses(Model $record): bool
    {
        $pengguna = auth()->user();

        if (! $pengguna || ! $record instanceof Keluarga) {
            return false;
        }

        return $pengguna->bolehMelihatDasawisma($record->dasawisma_id);
    }

    public static function pastikanTidakTerkunci(): void
    {
        if (Periode::adaYangTerkunciUntuk(now())) {
            Notification::make()
                ->danger()
                ->title('Periode pendataan sedang dikunci')
                ->body('Data pada rentang tanggal periode yang terkunci tidak dapat diubah. Buka kunci periode terlebih dahulu di halaman Pengaturan.')
                ->persistent()
                ->send();

            throw new Halt();
        }
    }

    public static function getNavigationBadge(): ?string
    {
        $jumlah = static::getEloquentQuery()
            ->where('status_data', 'TERDATA')
            ->count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    public static function getNavigationBadgeColor(): string | array | null
    {
        return 'success';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKeluargas::route('/'),
            'create' => CreateKeluarga::route('/create'),
            'view' => ViewKeluarga::route('/{record}'),
            'edit' => EditKeluarga::route('/{record}/edit'),
        ];
    }
}
