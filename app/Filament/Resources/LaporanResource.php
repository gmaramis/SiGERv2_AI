<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LaporanResource\Pages;
use App\Filament\Resources\LaporanResource\RelationManagers;
use App\Models\Laporan;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class LaporanResource extends Resource
{
    protected static ?string $model = Laporan::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document';

    protected static ?string $navigationGroup = 'Laporan';
    protected static ?string $pluralLabel = 'Laporan Kunjungan PB';
    protected static ?string $modelLabel = 'Laporan Kunjungan PB';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Select::make('id_jadwal')
                            ->required()
                            ->disabled()
                            ->hint(fn (Laporan $record) => Carbon::parse($record->jadwal->tgl_kunjungan)->format('d F Y'))
                            ->searchable()
                            ->preload()
                            ->relationship('jadwal', 'no_jadwal'),
                        Forms\Components\DatePicker::make('tgl_kunjungan')
                            ->required(),
                        Forms\Components\Select::make('id_pb')
                            ->label('Pendatang Baru')
                            ->disabled()
                            ->required()
                            ->preload()
                            ->searchable()
                            ->relationship('pendatang_baru', 'nama_lengkap'),
                        Forms\Components\TextInput::make('nm_pelayan')
                            ->label('Pelayan')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\MarkdownEditor::make('laporan')
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'redo',
                                'strike',
                                'undo',
                            ])->columnSpanFull(),
                    ])->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('jadwal.no_jadwal')
                    ->label('Nomor')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tgl_kunjungan')
                    ->label('Realisasi')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('pendatang_baru.nama_lengkap')
                    ->label('Pendatang Baru')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nm_pelayan')
                    ->label('Pelayan')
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
            'index' => Pages\ListLaporans::route('/'),
            'create' => Pages\CreateLaporan::route('/create'),
            'edit' => Pages\EditLaporan::route('/{record}/edit'),
        ];
    }
}
