<?php

namespace App\Filament\Resources\Wilayahs;

use App\Filament\Resources\Wilayahs\Pages\CreateWilayah;
use App\Filament\Resources\Wilayahs\Pages\EditWilayah;
use App\Filament\Resources\Wilayahs\Pages\ListWilayahs;
use App\Filament\Resources\Wilayahs\Schemas\WilayahForm;
use App\Filament\Resources\Wilayahs\Tables\WilayahsTable;
use App\Models\User;
use App\Models\Wilayah;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WilayahResource extends Resource
{
    protected static ?string $slug = 'wilayah';

    protected static ?string $model = Wilayah::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?string $navigationLabel = 'Wilayah';

    protected static ?string $modelLabel = 'wilayah';

    protected static ?string $pluralModelLabel = 'wilayah';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return WilayahForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WilayahsTable::configure($table);
    }

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->adalahPengurus();
    }

    public static function canCreate(): bool
    {
        return (bool) auth()->user()?->adalahAdmin();
    }

    public static function canView(Model $record): bool
    {
        if (! auth()->user()?->adalahPengurus()) {
            return false;
        }

        $ids = auth()->user()->idWilayahTerlihat();

        if ($ids === null) {
            return true;
        }

        return in_array((int) $record->getKey(), $ids, true);
    }

    public static function canEdit(Model $record): bool
    {
        return (bool) auth()->user()?->adalahAdmin();
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->withCount('keluarga');
        $ids = auth()->user()?->idWilayahTerlihat();

        return $ids === null ? $query : $query->whereIn('id', $ids);
    }

    public static function canDelete(Model $record): bool
    {
        if (! auth()->user()?->adalahAdmin() || ! $record instanceof Wilayah) {
            return false;
        }

        if ($record->tingkat === 'DESA' || $record->anak()->exists()) {
            return false;
        }

        return ! $record->keluarga()->exists()
            && ! User::where('dasawisma_id', $record->id)->exists();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWilayahs::route('/'),
            'create' => CreateWilayah::route('/create'),
            'edit' => EditWilayah::route('/{record}/edit'),
        ];
    }
}
