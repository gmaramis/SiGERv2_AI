<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BaptisanResource\Pages;
use App\Filament\Resources\BaptisanResource\RelationManagers;
use App\Models\Anggota;
use App\Models\Baptisan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use PhpOffice\PhpWord\TemplateProcessor;

class BaptisanResource extends Resource
{
    protected static ?string $model = Baptisan::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'Surat';
    protected static ?string $pluralLabel = 'Surat Baptisan';
    protected static ?string $modelLabel = 'Surat Baptisan';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('no_suratb')
                            ->label('No. Surat')
                            ->autofocus()
                            ->default(fn() => 'B-' . now()->format('ymd') . '-' . mt_rand(10000, 99999))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('tgl_surat')
                            ->required(),
                        Forms\Components\Select::make('id_anggota')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function (callable $set, Get $get) {
                                $anggota = Anggota::find($get('id_anggota'));
                                $set('nama', $anggota->nama ?? null);
                                $set('tempat_lahir', $anggota->tempat_lahir ?? null);
                                $set('tgl_lahir', $anggota->tgl_lahir ?? null);
                            })
                            ->label('Anggota')
                            ->relationship('anggota', 'nama'),
                        Forms\Components\TextInput::make('nama')
                            ->label('Nama')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('tempat_lahir')
                            ->required()
                            ->default(function (callable $get) {
                                return Anggota::find($get('id_anggota'))->tempat_lahir ?? null;
                            })
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('tgl_lahir')
                            ->default(function (callable $get) {
                                return Anggota::find($get('id_anggota'))->tgl_lahir ?? null;
                            })
                            ->required(),
                        Forms\Components\TextInput::make('nama_ayah')
                            ->label('Ayah')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nama_ibu')
                            ->label('Ibu')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('tgl_baptis')
                            ->required(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('no_suratb')
                    ->label('No. Surat')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tgl_surat')
                    ->date()
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama')
                    ->label('Nama')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tempat_lahir')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tgl_lahir')
                    ->date()
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_ayah')
                    ->label('Ayah')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_ibu')
                    ->label('Ibu')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                Tables\Columns\TextColumn::make('anggota.nama')
                    ->label('Anggota')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tgl_baptis')
                    ->date()
                    ->sortable(),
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
                Tables\Actions\Action::make('Cetak')
                    ->icon('heroicon-s-printer')
                    ->action(function ($record) {
                        $templateProcessor = new TemplateProcessor('surat_baptisan.docx');
                        $templateProcessor->setValues([
                            'no_suratb' => $record['no_suratb'],
                            'nama' => $record['nama'],
                            'tempat_lahir' => $record['tempat_lahir'],
                            'tgl_lahir' => tglIndonesia($record['tgl_lahir']),
                            'nama_ayah' => $record['nama_ayah'],
                            'nama_ibu' => $record['nama_ibu'],
                            'tgl_surat' => tglIndonesia($record['tgl_surat']),
                            'tgl_baptis' => tglIndonesia($record['tgl_baptis'])
                        ]);
                        $doc = 'surat_baptisan/' . str_replace('/', '-', $record['no_suratb']) . '.docx';
                        $templateProcessor->saveAs($doc);

                        return response()->download(public_path($doc));
                    }),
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
            'index' => Pages\ListBaptisans::route('/'),
            'create' => Pages\CreateBaptisan::route('/create'),
            'edit' => Pages\EditBaptisan::route('/{record}/edit'),
        ];
    }
}
