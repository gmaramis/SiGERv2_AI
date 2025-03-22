<?php

namespace App\Filament\Resources\NewCommersResource\RelationManagers;

use App\Models\Jadwal;
use App\Models\NewCommers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class JadwalRelationManager extends RelationManager
{
    protected static string $relationship = 'jadwal';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('no_jadwal')
                    ->label('Nomor')
                    ->default(fn() => 'JADPB-' . date('YmdHis'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('id_pb')
                    ->label('Pendatang Baru')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->relationship('pendatang_baru', 'nama_lengkap', function (Builder $query) {
                        $query->where('is_layani', 1);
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
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('no_jadwal')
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
            ->description('Penjadwalan dihari senin dan selasa')
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->disabled(!in_array(now()->dayOfWeek(), [1, 2]))
                    ->modalHeading('Jadwal')
                    ->label('Buat Jadwal'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
