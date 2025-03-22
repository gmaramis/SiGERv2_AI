<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AnggotaKelasResource\Pages;
use App\Filament\Resources\AnggotaKelasResource\RelationManagers;
use App\Models\AnggotaKelas;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AnggotaKelasResource extends Resource
{
    protected static ?string $model = AnggotaKelas::class;

    protected static ?string $navigationIcon = 'heroicon-o-bars-arrow-up';

    protected static ?string $navigationGroup = 'Anggota';
    protected static ?string $pluralLabel = 'Kelas';
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'Kelas';
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Select::make('id_anggota')
                            ->label('Anggota')
                            ->required()
                            ->preload()
                            ->relationship('anggota', 'nama')->searchable(),
                        Forms\Components\Select::make('id_kelas')
                            ->label('Kelas')
                            ->required()
                            ->preload()
                            ->relationship('kelas', 'nama')->searchable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id_anggota')
                    ->label('Anggota')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('id_kelas')
                    ->label('Kelas')
                    ->numeric()
                    ->sortable(),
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnggotaKelas::route('/'),
            'create' => Pages\CreateAnggotaKelas::route('/create'),
            'edit' => Pages\EditAnggotaKelas::route('/{record}/edit'),
        ];
    }
}
