<?php

namespace App\Filament\Resources\OikosResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class JurnalOikosRelationManager extends RelationManager
{
    protected static string $relationship = 'jurnal_oikos';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\DatePicker::make('tgl_jurnal')
                    ->label('Hari/Tanggal')
                    ->columnSpanFull()
                    ->required(),
                Forms\Components\Toggle::make('a')
                    ->label('A. Doa 5 jari')
                    ->required(),
                Forms\Components\Toggle::make('b')
                    ->label('B. Doa Syafaat')
                    ->required(),
                Forms\Components\Textarea::make('c')
                    ->label('C. Tindakan cinta OIKOS')
                    ->maxLength(255),
                Forms\Components\Textarea::make('d')
                    ->label('D. Tindakan peduli OIKOS')
                    ->maxLength(255),
                Forms\Components\Textarea::make('e')
                    ->label('E. Tindakan perawatan OIKOS')
                    ->maxLength(255),
                Forms\Components\Radio::make('f')
                    ->label('F. Respon')
                    ->required()
                    ->options([
                        'a' => 'A. Sikap bermusuhan menentang apapun yang berhubungan dengan kekristenan',
                        'b' => 'B. Netral (tidak bersifat bermusuhan maupun tertarik)',
                        'c' => 'C. Tertarik (terbuka untuk mendengar fakta-fakta kekristenan)',
                        'd' => 'D. Tertarik murni (terbuka untuk kemungkinan) menjadi kristen',
                        'e' => 'E. Keputusan (siap untuk menerima Kristus)',
                    ])
                    ->default('a'),
                Forms\Components\Toggle::make('kegiatan')
                    ->columnSpanFull()
                    ->label('Sudah dilakukan kegiatan cinta dan peduli OIKOS')
                    ->live()
                    ->default(1)
                    ->required(),
                Forms\Components\Textarea::make('penghalang')
                    ->label('Alasan/penghalang belum dilakukan')
                    // ->default(function (Get $get) {
                    //     return $get('kegiatan');
                    // })
                    ->hidden(fn(Get $get) => $get('kegiatan'))
                    ->columnSpanFull()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('kegiatan')
            ->columns([
                Tables\Columns\TextColumn::make('tgl_jurnal')
                    ->date('l, d F Y')
                    ->label('Hari/Tanggal'),
                Tables\Columns\TextColumn::make('a')
                    ->badge()
                    ->formatStateUsing(function ($state) {
                        return $state ? 'Ya' : 'Tidak';
                    })
                    ->color(fn($state) => $state ? 'success' : 'danger')
                    ->label('A. Doa 5 jari'),
                Tables\Columns\TextColumn::make('b')
                    ->badge()
                    ->formatStateUsing(function ($state) {
                        return $state ? 'Ya' : 'Tidak';
                    })
                    ->color(fn($state) => $state ? 'success' : 'danger')
                    ->label('B. Doa Syafaat'),
                Tables\Columns\TextColumn::make('c')
                    ->label('C. Tindakan cinta OIKOS'),
                Tables\Columns\TextColumn::make('d')
                    ->label('D. Tindakan peduli OIKOS'),
                Tables\Columns\TextColumn::make('e')
                    ->label('E. Tindakan perawatan OIKOS'),
                Tables\Columns\TextColumn::make('f')
                    ->label('F. Respon'),
                Tables\Columns\TextColumn::make('kegiatan')
                    ->badge()
                    ->formatStateUsing(function ($state) {
                        return $state ? 'Ya' : 'Tidak';
                    })
                    ->color(fn($state) => $state ? 'success' : 'danger')
                    ->label('Sudah dilakukan kegiatan cinta dan peduli OIKOS'),
                Tables\Columns\TextColumn::make('alasan')
                    ->label('Alasan/penghalang belum dilakukan'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Jurnal OIKOS'),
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
