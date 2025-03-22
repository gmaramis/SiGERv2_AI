<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PernikahanResource\Pages;
use App\Filament\Resources\PernikahanResource\RelationManagers;
use App\Filament\Resources\PernikahanResource\RelationManagers\AnakRelationManager;
use App\Models\Anggota;
use App\Models\Pernikahan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PernikahanResource extends Resource
{
    protected static ?string $model = Pernikahan::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Referensi';
    protected static ?string $pluralLabel = 'Pernikahan';
    protected static ?string $modelLabel = 'Pernikahan';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('no_kk')
                            ->label('No. KK')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('tgl_nikah')
                            ->label('Tgl. Pernikahan')
                            ->required(),
                        Forms\Components\TextInput::make('nm_keluarga')
                            ->label('Nama Keluarga')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('id_anggota')
                            ->label('Suami')
                            ->required()
                            ->options(Anggota::where('jk', 'Pria')->pluck('nama', 'id'))
                            ->preload()
                            ->searchable(),
                        Forms\Components\TextInput::make('nm_pasangan')
                            ->label('Istri')
                            ->required()
                            ->maxLength(255),
                    ])->columnSpan(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tgl_nikah')
                    ->label('Tgl. Pernikahan')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_kk')
                    ->label('No. KK')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nm_keluarga')
                    ->label('Keluarga')
                    ->searchable(),
                Tables\Columns\TextColumn::make('anggota.nama')
                    ->label('Suami')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nm_pasangan')
                    ->label('Istri')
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
            ]);
    }

    public static function getRelations(): array
    {
        return [
            AnakRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPernikahans::route('/'),
            'create' => Pages\CreatePernikahan::route('/create'),
            'edit' => Pages\EditPernikahan::route('/{record}/edit'),
        ];
    }
}
