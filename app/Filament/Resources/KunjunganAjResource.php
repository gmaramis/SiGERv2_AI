<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KunjunganAjResource\Pages;
use App\Filament\Resources\KunjunganAjResource\RelationManagers;
use App\Models\KunjunganAj;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class KunjunganAjResource extends Resource
{
    protected static ?string $model = KunjunganAj::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Realisasi Kunjungan';
    protected static ?string $pluralLabel = 'Jemaat';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\DatePicker::make('tgl_kunjungan')
                    ->required(),
                Forms\Components\TextInput::make('id_aj')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('nm_pelayan')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('laporan')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tgl_kunjungan')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('id_aj')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nm_pelayan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('laporan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(function (Builder $query): Builder {
                $arr = auth()->user()->times;
                $where = [];
                foreach ($arr as $a) {
                    $where[] = $a->id;
                }

                if (auth()->user()->hasRole(['Leaders']) && auth()->user()->hasRole(['Hospitality'])) {
                    return $query->where('st_aktif', 1)->whereIn('id_time', $where)->orWhere('is_time', 'Belum')->orderBy('id', 'desc');
                } elseif (auth()->user()->hasRole('Leaders') || auth()->user()->hasRole('Partners')) {
                    return $query->where('st_aktif', 1)->whereIn('id_time', $where)->orderBy('id', 'desc');
                } elseif (auth()->user()->hasRole(['Koordinator TIME'])) {
                    return $query->where('st_aktif', 1)->where('is_time', 'Ya')->orderBy('id', 'desc');
                } elseif (auth()->user()->hasRole(['Hospitality'])) {
                    return $query->where('st_aktif', 1)->where('is_time', 'Belum')->orderBy('id', 'desc');
                } else {
                    return $query->orderBy('id', 'desc');
                }
            });
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKunjunganAjs::route('/'),
            'create' => Pages\CreateKunjunganAj::route('/create'),
            'edit' => Pages\EditKunjunganAj::route('/{record}/edit'),
        ];
    }
}
