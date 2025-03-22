<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JadwalAjResource\Pages;
use App\Filament\Resources\JadwalAjResource\RelationManagers;
use App\Models\JadwalAj;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Closure;

class JadwalAjResource extends Resource
{
    protected static ?string $model = JadwalAj::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationGroup = 'Jadwal Kunjungan';
    protected static ?string $pluralLabel = 'Jadwal KunjunganJemaat';
    protected static ?string $modelLabel = 'Jadwal Kunjungan Jemaat';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Jadwal')
                    ->description('Kunjungan Anggota Jemaat')
                    ->schema([
                        Forms\Components\TextInput::make('no_jadwal')
                            ->label('Nomor')
                            ->default(fn() => 'JADAJ-' . date('YmdHis'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('id_aj')
                            ->label('Anggota')
                            ->required()
                            ->preload()
                            ->searchable()
                            ->relationship('anggota', 'nama', function (Builder $query) {
                                $arr = auth()->user()->times;

                                $where = [];
                                foreach ($arr as $a) {
                                    $where[] = $a->id;
                                }

                                if (auth()->user()->can('view_jadwal::aj')) {
                                    if (auth()->user()->hasRole(['Leaders', 'Partners', 'Orang Tua Rohani'])) {
                                        $query->whereIn('id_time', $where);
                                    }
                                }

                                // return $query;
                            }),
                        Forms\Components\DatePicker::make('tgl_kunjungan')
                            ->label('Dari tanggal')
                            ->required(),
                        Forms\Components\DatePicker::make('tgl_kunjungan2')
                            ->label('s/d tanggal'),
                        Forms\Components\TextInput::make('nm_pelayan')
                            ->label('Pelayan')
                            ->required()
                            ->maxLength(255),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('no_jadwal')
                    ->label('Nomor')
                    ->default(fn() => 'JADAJ-' . date('YmdHis'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('anggota.nama')
                    ->label('Anggota')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('anggota.time.nama_time')
                    ->label('Anggota')
                    ->numeric()
                    ->sortable(),
                // Tables\Columns\TextColumn::make('tgl_kunjungan')
                //     ->label('Kunjungan I')
                //     ->date()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('tgl_kunjungan2')
                //     ->label('Kunjungan II')
                //     ->date()
                //     ->sortable(),
                Tables\Columns\TextColumn::make('nm_pelayan')
                    ->label('Pelayan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->formatStateUsing(function (JadwalAj $record) {
                        return $record->status == '0' ? 'Draft/Belum Terlaksana' : ($record->status == '1' ? 'Terlaksana' : 'Gagal');
                    })
                    ->color(function (JadwalAj $record) {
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
                    ->hidden(function (JadwalAj $record) {
                        return $record->status == '1' ? true : false;
                    })
                    ->label('Edit/Laporan'),
            ])
            ->description('Penjadwalan kunjungan dihari senin dan selasa')
            ->recordUrl(null) // disable clickable rows
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(function (Builder $query) {
                $arr = auth()->user()->times;

                $where = [];
                foreach ($arr as $a) {
                    $where[] = $a->id;
                }


                if (auth()->user()->can('view_jadwal::aj')) {
                    if (auth()->user()->hasRole(['Leaders', 'Partners', 'Orang Tua Rohani'])) {
                        $query->whereHas('anggota', function ($query) use ($where) {
                            $query->whereIn('id_time', $where);
                        });
                    }
                }
                $query->orderBy('id', 'desc');
            });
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
            'index' => Pages\ListJadwalAjs::route('/'),
            'create' => Pages\CreateJadwalAj::route('/create'),
            'edit' => Pages\EditJadwalAj::route('/{record}/edit'),
        ];
    }
}
