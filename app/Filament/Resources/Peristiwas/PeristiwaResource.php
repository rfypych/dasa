<?php

namespace App\Filament\Resources\Peristiwas;

use App\Filament\Resources\Peristiwas\Pages\CreatePeristiwa;
use App\Filament\Resources\Peristiwas\Pages\EditPeristiwa;
use App\Filament\Resources\Peristiwas\Pages\ListPeristiwas;
use App\Filament\Resources\Peristiwas\Schemas\PeristiwaForm;
use App\Filament\Resources\Peristiwas\Tables\PeristiwasTable;
use App\Models\Keluarga;
use App\Models\Periode;
use App\Models\Peristiwa;
use BackedEnum;
use Carbon\Carbon;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PeristiwaResource extends Resource
{
    protected static ?string $slug = 'peristiwa';

    protected static ?string $model = Peristiwa::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?string $navigationLabel = 'Peristiwa';

    protected static ?string $modelLabel = 'peristiwa';

    protected static ?string $pluralModelLabel = 'peristiwa';

    protected static string | \UnitEnum | null $navigationGroup = 'Pendataan';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return PeristiwaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PeristiwasTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $daftar = auth()->user()?->idDasawismaTerlihat();

        if ($daftar !== null) {
            $query->whereHas('keluarga', fn (Builder $q) => $q->whereIn('dasawisma_id', $daftar));
        }

        return $query;
    }

    public static function canViewAny(): bool
    {
        return auth()->check();
    }

    public static function canCreate(): bool
    {
        return auth()->check() && ! static::tanggalTerkunci(null);
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->check()
            && static::bolehMengakses($record)
            && ! static::tanggalTerkunci($record->tanggal);
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->check()
            && static::bolehMengakses($record)
            && ! static::tanggalTerkunci($record->tanggal);
    }

    /**
     * Periode terkunci menutup perubahan pada tanggal peristiwa yang berada
     * di dalam rentangnya, dan juga menutup seluruh perubahan selama periode
     * yang sedang berjalan masih terkunci.
     */
    public static function tanggalTerkunci(string|\DateTimeInterface|null $tanggal): bool
    {
        if (Periode::adaYangTerkunciUntuk(now())) {
            return true;
        }

        return filled($tanggal) && Periode::adaYangTerkunciUntuk(Carbon::parse($tanggal));
    }

    public static function bolehMengakses(Model $record): bool
    {
        $pengguna = auth()->user();

        if (! $pengguna || ! $record instanceof Peristiwa) {
            return false;
        }

        return $pengguna->bolehMelihatDasawisma($record->keluarga?->dasawisma_id);
    }

    /** @return array<int, string> */
    public static function pilihanKeluarga(): array
    {
        $query = Keluarga::query()->where('status_data', 'TERDATA');
        $daftar = auth()->user()?->idDasawismaTerlihat();

        if ($daftar !== null) {
            $query->whereIn('dasawisma_id', $daftar);
        }

        return $query->orderBy('nama_kepala')->pluck('nama_kepala', 'id')->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeristiwas::route('/'),
            'create' => CreatePeristiwa::route('/create'),
            'edit' => EditPeristiwa::route('/{record}/edit'),
        ];
    }
}
