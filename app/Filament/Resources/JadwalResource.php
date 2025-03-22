<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JadwalResource\Pages;
use App\Filament\Resources\JadwalResource\RelationManagers;
use App\Models\Jadwal;
use App\Models\NewCommers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class JadwalResource extends Resource
{
    protected static ?string $model = Jadwal::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Jadwal Kunjungan';
    protected static ?string $pluralLabel = 'Jadwal Kunjungan PB';
    protected static ?string $modelLabel = 'Jadwal Kunjungan PB';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()

                    ->schema([
                        Forms\Components\TextInput::make('no_jadwal')
                            ->label('Nomor')
                            ->default(fn () => 'JADPB-' . date('YmdHis'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('id_pb')
                            ->label('Pendatang Baru')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->options(NewCommers::where('is_layani', 1)->pluck('nama_lengkap', 'id')),
                        Forms\Components\DatePicker::make('tgl_kunjungan')
                            ->label('Dari tanggal')
                            ->required(),
                        Forms\Components\DatePicker::make('tgl_kunjungan2')
                            ->label('s/d tanggal'),
                        Forms\Components\TextInput::make('nm_pelayan')
                            ->label('Pelayan')
                            ->required()
                            ->maxLength(255),
                    ])->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // Tables\Columns\TextColumn::make('no_jadwal')
                //     ->label('Nomor')
                //     ->searchable(),
                Tables\Columns\TextColumn::make('tgl_kunjungan')
                    ->label('Rencana')
                    ->date()
                    ->sortable(),
                // Tables\Columns\TextColumn::make('tgl_kunjungan2')
                //     ->label('Kunjungan II')
                //     ->date()
                //     ->sortable(),
                Tables\Columns\TextColumn::make('pendatang_baru.nama_lengkap')
                    ->label('Pendatang Baru')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nm_pelayan')
                    ->label('Pelayan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->formatStateUsing(function (Jadwal $record) {
                        return $record->status == '0' ? 'Draft/Belum Terlaksana' : ($record->status == '1' ? 'Terlaksana' : 'Gagal');
                    })
                    ->color(function (Jadwal $record) {
                        return $record->status == '0' ? 'warning' : ($record->status == '1' ? 'success' : 'danger');
                    })
                    ->badge(),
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
                Tables\Actions\EditAction::make()
                    ->disabled(function (Jadwal $record) {
                        return $record->status == '1' || $record->status == '2' ? true : false;
                    }),
            ])
            ->recordUrl(null)
            ->description('Penjadwalan kunjungan dihari senin dan selasa')
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->orderBy('id', 'desc'));
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\LaporanRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJadwals::route('/'),
            'create' => Pages\CreateJadwal::route('/create'),
            'edit' => Pages\EditJadwal::route('/{record}/edit'),
        ];
    }
}
