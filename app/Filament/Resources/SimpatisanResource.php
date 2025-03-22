<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SimpatisanResource\Pages;
use App\Filament\Resources\SimpatisanResource\RelationManagers;
use App\Models\Simpatisan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class SimpatisanResource extends Resource
{
    protected static ?string $model = Simpatisan::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Referensi';
    protected static ?string $pluralLabel = 'Simpatisan';
    protected static ?string $modelLabel = 'Simpatisan';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    // ->description('Anggota')
                    ->schema([
                        Forms\Components\TextInput::make('no_ktp')
                            ->label('No. KTP')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nama')
                            ->required()
                            ->maxLength(100),
                        Forms\Components\TextInput::make('tempat_lahir')
                            ->required()
                            ->maxLength(50),
                        Forms\Components\DatePicker::make('tgl_lahir')
                            ->required(),
                        Forms\Components\Radio::make('jk')
                            ->label('Pria/Wanita')
                            ->default('Pria')
                            ->required()
                            ->inline()
                            ->options(['Pria' => 'Pria', 'Wanita' => 'Wanita']),
                        Forms\Components\MarkdownEditor::make('alamat')
                            ->required()
                            ->columnSpanFull()
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'redo',
                                'strike',
                                'undo',
                            ])
                            ->maxLength(100),
                        Forms\Components\TextInput::make('no_telp')
                            ->tel()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(100),
                        Forms\Components\TextInput::make('pekerjaan')
                            ->required()
                            ->maxLength(100),
                        Forms\Components\Radio::make('status_nikah')
                            ->options([
                                'Single' => 'Single',
                                'Menikah' => 'Menikah',
                                'Duda / Janda' => 'Duda / Janda',
                            ])
                            ->inline()
                            ->default('Single'),
                        Forms\Components\Radio::make('pend_akhir')
                            ->label('Pendidikan Terakhir')
                            ->options([
                                'SD' => 'SD',
                                'SMP' => 'SMP',
                                'SMA/SMK' => 'SMA/SMK',
                                'S-1' => 'S-1',
                                'S-2' => 'S-2',
                                'S-3' => 'S-3',
                            ])
                            ->inline()
                            ->default('SD'),
                        Forms\Components\Radio::make('is_time')
                            ->options([
                                'Ya' => 'Ya',
                                'Belum' => 'Belum',
                            ])
                            ->inline()
                            ->default('Belum')
                            ->live(),
                        Forms\Components\Select::make('id_time')
                            ->label('TIME')
                            ->preload()
                            ->searchable()
                            ->hidden(fn(callable $get): bool => $get('is_time') === 'Belum')
                            ->relationship('time', 'nama_time'),
                        Forms\Components\Hidden::make('stat_anggota')
                        ->default('Simpatisan'),
                        Forms\Components\Toggle::make('st_aktif')
                            ->label('Aktif')
                            ->required(),
                        Forms\Components\Select::make('kelas')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('nama')
                                    ->required()
                                    ->live(debounce: 500)
                                    ->afterStateUpdated(fn(callable $set, Get $get) => $set('slug', Str::slug($get('nama'))))
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('slug')
                                    ->required()
                                    ->maxLength(255),
                            ])
                            ->relationship('kelas', 'nama'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('no_ktp')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama')
                    ->searchable(),
                Tables\Columns\TextColumn::make('jk')
                    ->label('Pria/Wanita')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tempat_lahir')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tgl_lahir')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('alamat')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                Tables\Columns\TextColumn::make('no_telp')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                Tables\Columns\TextColumn::make('pekerjaan')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                Tables\Columns\TextColumn::make('status_nikah')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->badge(),
                Tables\Columns\TextColumn::make('pend_akhir')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('is_time')
                    ->badge(),
                Tables\Columns\TextColumn::make('time.nama_time')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('stat_anggota')
                    ->badge(),
                Tables\Columns\IconColumn::make('st_aktif')
                    ->label('Status')
                    ->boolean(),
                Tables\Columns\TextColumn::make('kelas.nama')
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
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(function (Builder $query): Builder {
                return $query->where('stat_anggota', 'Simpatisan')
                ->orderBy('id', 'desc');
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
            'index' => Pages\ListSimpatisans::route('/'),
            'create' => Pages\CreateSimpatisan::route('/create'),
            'view' => Pages\ViewSimpatisan::route('/{record}'),
            'edit' => Pages\EditSimpatisan::route('/{record}/edit'),
        ];
    }
}
