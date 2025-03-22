<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LaporanAjResource\Pages;
use App\Filament\Resources\LaporanAjResource\RelationManagers;
use App\Models\LaporanAj;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class LaporanAjResource extends Resource
{
    protected static ?string $model = LaporanAj::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document';

    protected static ?string $navigationGroup = 'Laporan';
    protected static ?string $pluralLabel = 'Laporan Kunjungan Jemaat';
    protected static ?string $modelLabel = 'Laporan Kunjungan Jemaat';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Laporan')
                    ->description('Kunjungan Anggota Jemaat')
                    ->schema([
                        Forms\Components\Select::make('id_jadwal')
                            ->required()
                            ->disabled()
                            ->hint(fn(LaporanAj $record) => (Carbon::parse($record->jadwal->tgl_kunjungan1)->format('d M Y')))
                            ->relationship('jadwal', 'no_jadwal'),
                        Forms\Components\Select::make('id_aj')
                            ->label('Anggota')
                            ->required()
                            ->disabled()
                            ->hint(fn(LaporanAj $record) => ($record->jadwal->anggota->time->nama_time ?? null))
                            ->relationship('anggota', 'nama'),
                        Forms\Components\DatePicker::make('tgl_kunjungan')
                            ->label('Realisasi')
                            ->required(),
                        Forms\Components\TextInput::make('nm_pelayan')
                            ->label('Pelayan')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\RichEditor::make('laporan')
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'redo',
                                'strike',
                                'underline',
                                'undo',
                            ])
                            ->columnSpanFull(),
                    ])->columns(2),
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
                Tables\Columns\TextColumn::make('jadwal.tgl_kunjungan')
                    ->label('Jadwal')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tgl_kunjungan')
                    ->label('Realisasi')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('anggota.nama')
                    ->label('Anggota')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('anggota.time.nama_time')
                    ->label('TIME')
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
            ])
            // ->recordUrl(null)
            ->modifyQueryUsing(function (Builder $query) {
                $arr = auth()->user()->times;
                $where = [];
                foreach ($arr as $a) {
                    $where[] = $a->id;
                }

                if (auth()->user()->hasRole(['Leaders']) && auth()->user()->hasRole(['Hospitality'])) {
                    $query->whereHas('anggota', function ($query) use ($where) {
                        $query->whereIn('id_time', $where)
                            ->orWhere('is_time', 'Belum');
                    })->orderBy('id', 'desc');
                } elseif (auth()->user()->hasRole('Leaders') || auth()->user()->hasRole('Partners')) {
                    $query->whereHas('anggota', function ($query) use ($where) {
                        $query->whereIn('id_time', $where)
                            ->orWhere('is_time', 'Belum');
                    })->orderBy('id', 'desc');
                } elseif (auth()->user()->hasRole(['Koordinator TIME'])) {
                    $query->whereHas('anggota', function ($query) use ($where) {
                        $query->where('is_time', 'Ya');
                    })->orderBy('id', 'desc');
                } elseif (auth()->user()->hasRole(['Hospitality'])) {
                    $query->whereHas('anggota', function ($query) use ($where) {
                        $query->where('is_time', 'Belum');
                    })->orderBy('id', 'desc');
                } else {

                    $query->orderBy('id', 'desc');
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
            'index' => Pages\ListLaporanAjs::route('/'),
            'create' => Pages\CreateLaporanAj::route('/create'),
            'edit' => Pages\EditLaporanAj::route('/{record}/edit'),
        ];
    }
}
