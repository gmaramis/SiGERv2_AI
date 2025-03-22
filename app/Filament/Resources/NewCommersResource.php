<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NewCommersResource\Pages;
use App\Filament\Resources\NewCommersResource\RelationManagers;
use App\Filament\Resources\NewCommersResource\RelationManagers\AttendancesRelationManager;
use App\Filament\Resources\NewCommersResource\RelationManagers\JadwalRelationManager;
use App\Models\NewCommers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class NewCommersResource extends Resource
{
    protected static ?string $model = NewCommers::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Referensi';
    protected static ?string $pluralLabel = 'Pendatang Baru';
    protected static ?string $modelLabel = 'Pendatang Baru';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\DatePicker::make('tgl_datang')
                            ->required(),
                        Forms\Components\TextInput::make('nama_lengkap')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('tgl_lahir')
                            ->required(),
                        Forms\Components\MarkdownEditor::make('alamat')
                            ->required()
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'redo',
                                'strike',
                                'undo',
                            ])
                            ->columnSpanFull()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('no_telp')
                            ->tel()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('pekerjaan')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Toggle::make('is_layani')
                            ->label('Ingin dilayani?')
                            ->required(),
                    ])->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tgl_datang')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nama_lengkap')
                    ->searchable(),
                Tables\Columns\TextColumn::make('alamat')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tgl_lahir')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_telp')
                    ->searchable(),
                Tables\Columns\TextColumn::make('pekerjaan')
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_layani')
                    ->label('Ingin dilayani?')
                    ->boolean(),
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
            JadwalRelationManager::class,
            AttendancesRelationManager::class
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNewCommers::route('/'),
            'create' => Pages\CreateNewCommers::route('/create'),
            'edit' => Pages\EditNewCommers::route('/{record}/edit'),
        ];
    }
}
