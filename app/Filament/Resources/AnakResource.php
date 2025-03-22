<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AnakResource\Pages;
use App\Models\Anak;
use App\Models\Anggota;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AnakResource extends Resource
{
    protected static ?string $model = Anak::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-plus';

    protected static ?string $navigationGroup = 'Pernikahan';
    protected static ?string $pluralLabel = 'Anak';

    // hide resource
    protected static bool $shouldRegisterNavigation = false;


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Select::make('id_pernikahan')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->relationship('pernikahan', 'nm_keluarga')
                            ->createOptionForm([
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
                                    ->relationship('anggota', 'nama', function (Builder $query) {
                                        $query->where('jk', 'Pria');
                                    })
                                    ->preload()
                                    ->searchable(),
                                Forms\Components\TextInput::make('nm_pasangan')
                                    ->label('Istri')
                                    ->required()
                                    ->maxLength(255),
                            ]),
                        Forms\Components\TextInput::make('nama_anak1')
                            ->label('Anak I')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nama_anak2')
                            ->label('Anak II')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nama_anak3')
                            ->label('Anak III')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nama_anak4')
                            ->label('Anak IV')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nama_anak5')
                            ->label('Anak V')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nama_anak6')
                            ->label('Anak VI')
                            ->maxLength(255),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('pernikahan.nm_keluarga')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nama_anak1')
                    ->label('Anak I')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_anak2')
                    ->label('Anak II')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_anak3')
                    ->label('Anak III')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_anak4')
                    ->label('Anak IV')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_anak5')
                    ->label('Anak V')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_anak6')
                    ->label('Anak VI')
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnaks::route('/'),
            'create' => Pages\CreateAnak::route('/create'),
            'edit' => Pages\EditAnak::route('/{record}/edit'),
        ];
    }
}
