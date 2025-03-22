<?php

namespace App\Filament\Resources\AnggotaResource\RelationManagers;

use App\Models\JadwalAj;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class JadwalAjRelationManager extends RelationManager
{
    protected static string $relationship = 'jadwal_aj';

    public function form(Form $form): Form
    {
        return $form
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
                    ->relationship('anggota', 'nama'),
                Forms\Components\DatePicker::make('tgl_kunjungan')
                    ->label('Kunjungan I')
                    ->required(),
                Forms\Components\DatePicker::make('tgl_kunjungan2')
                    ->label('Kunjungan II'),
                Forms\Components\TextInput::make('nm_pelayan')
                    ->label('Pelayan')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nm_pelayan')
            ->columns([
                Tables\Columns\TextColumn::make('no_jadwal')
                    ->label('Nomor')
                    ->default(fn() => 'JADAJ-' . date('YmdHis'))
                    ->searchable(),
                // Tables\Columns\TextColumn::make('anggota.nama')
                //     ->label('Anggota')
                //     ->numeric()
                //     ->sortable(),

                Tables\Columns\TextColumn::make('anggota.time.nama_time')
                    ->label('TIME')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tgl_kunjungan')
                    ->label('Dari tanggal')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tgl_kunjungan2')
                    ->label('s/d tanggal')
                    ->date()
                    ->sortable(),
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
            ->description('Penjadwalan dihari senin dan selasa')
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->disabled(!in_array(now()->dayOfWeek(), [1, 2]))
                    ->modalHeading('Jadwal')
                    ->label('Jadwal'),
            ])
            ->heading('Jadwal')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
        ;
    }
}
