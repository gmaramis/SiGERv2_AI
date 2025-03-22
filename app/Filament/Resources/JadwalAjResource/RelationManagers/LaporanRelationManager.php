<?php

namespace App\Filament\Resources\JadwalAjResource\RelationManagers;

use App\Models\JadwalAj;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Arr;

class LaporanRelationManager extends RelationManager
{
    public $status;
    protected static string $relationship = 'laporan';
    protected static ?string $recordTitleAttribute = 'laporan';
    protected static ?string $modelLabel = 'Laporan Kunjungan Anggota';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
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
                Forms\Components\Radio::make('status')
                    ->required()
                    ->options([
                        '1' => 'Terlaksana',
                        '2' => 'Gagal',
                    ])
                    ->default('1'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('laporan')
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
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data, $livewire) {
                        $data['id_jadwal'] = $livewire->ownerRecord->id;
                        $data['id_aj'] = $livewire->ownerRecord->id_aj;
                        $this->status = $data['status'];
                        Arr::forget($data, 'status');
                        return $data;
                    })
                    ->after(function ($livewire) {
                        $jadwalaj = JadwalAj::findOrFail($livewire->ownerRecord->id);
                        $jadwalaj->status = $this->status;
                        $jadwalaj->save();
                    })
                    ->label('Laporan'),
            ])
            ->heading('Laporan')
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
