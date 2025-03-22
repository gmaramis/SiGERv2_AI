<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SuratPenyerahanAnakResource\Pages;
use App\Filament\Resources\SuratPenyerahanAnakResource\RelationManagers;
use App\Models\SuratPenyerahanAnak;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use PhpOffice\PhpWord\TemplateProcessor;

class SuratPenyerahanAnakResource extends Resource
{
    protected static ?string $model = SuratPenyerahanAnak::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document';
    protected static ?string $navigationGroup = 'Surat';
    protected static ?string $pluralLabel = 'Surat Penyerahan Anak';
    protected static ?string $modelLabel = 'Surat Penyerahan Anak';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('nomor')
                            ->required()
                            ->default('P-' . now()->format('ymd') . '-' . mt_rand(10000, 99999))
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('tgl_surat')
                            ->required(),
                        Forms\Components\DatePicker::make('tgl_penyerahan')
                            ->required(),
                        Forms\Components\TextInput::make('pendeta')
                            ->required()
                            ->maxLength(255),
                    ])->columns(2),
                Forms\Components\Section::make('Anak')
                    ->schema([
                        Forms\Components\TextInput::make('nama_anak')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('tempat_lahir')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('tgl_lahir')
                            ->required(),
                    ])->columns(2),
                Forms\Components\Section::make('Orang Tua')
                    ->schema([
                        Forms\Components\TextInput::make('nama_ayah')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nama_ibu')
                            ->required()
                            ->maxLength(255),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nomor')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_anak')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tempat_lahir')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tgl_lahir')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nama_ayah')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_ibu')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tgl_penyerahan')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('pendeta')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tgl_surat')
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
                        $templateProcessor = new TemplateProcessor('surat_penyerahan_anak.docx');
                        $templateProcessor->setValues([
                            'nomor' => $record['nomor'],
                            'nama_anak' => $record['nama_anak'],
                            'tempat_lahir' => $record['tempat_lahir'],
                            'tgl_lahir' => tglIndonesia($record['tgl_lahir']),
                            'nama_ayah' => $record['nama_ayah'],
                            'nama_ibu' => $record['nama_ibu'],
                            'tgl_penyerahan' => tglIndonesia($record['tgl_penyerahan']),
                            'pendeta' => $record['pendeta'],
                            'tgl_surat' => tglIndonesia($record['tgl_surat'])
                        ]);
                        $doc = 'surat_penyerahan_anak/' . str_replace('/', '-', $record['nomor']) . '.docx';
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
            'index' => Pages\ListSuratPenyerahanAnaks::route('/'),
            'create' => Pages\CreateSuratPenyerahanAnak::route('/create'),
            'edit' => Pages\EditSuratPenyerahanAnak::route('/{record}/edit'),
        ];
    }
}
