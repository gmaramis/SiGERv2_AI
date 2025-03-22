<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SuratNikahResource\Pages;
use App\Filament\Resources\SuratNikahResource\RelationManagers;
use App\Models\SuratNikah;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use PhpOffice\PhpWord\TemplateProcessor;

class SuratNikahResource extends Resource
{
    protected static ?string $model = SuratNikah::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Surat';
    protected static ?string $pluralLabel = 'Surat Nikah';
    protected static ?string $modelLabel = 'Surat Nikah';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('nomor')
                            ->default('N-' . now()->format('ymd') . '-' . mt_rand(10000, 99999))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('tgl_pernikahan')
                            ->required(),

                        Forms\Components\TextInput::make('dilayani_oleh')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('tgl_surat')
                            ->required(),
                    ])->columns(2),
                Forms\Components\Section::make('Suami')
                    ->schema([
                        Forms\Components\TextInput::make('suami')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('lahir_suami')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('ayah_suami')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('ibu_suami')
                            ->required()
                            ->maxLength(255),
                    ])->columns(2),
                Forms\Components\Section::make('Istri')
                    ->schema([
                        Forms\Components\TextInput::make('istri')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('lahir_istri')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('ayah_istri')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('ibu_istri')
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
                Tables\Columns\TextColumn::make('tgl_pernikahan')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('suami')
                    ->searchable(),
                Tables\Columns\TextColumn::make('lahir_suami')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ayah_suami')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ibu_suami')
                    ->searchable(),
                Tables\Columns\TextColumn::make('istri')
                    ->searchable(),
                Tables\Columns\TextColumn::make('lahir_istri')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ayah_istri')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ibu_istri')
                    ->searchable(),
                Tables\Columns\TextColumn::make('dilayani_oleh')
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
                        $templateProcessor = new TemplateProcessor('surat_nikah.docx');
                        $templateProcessor->setValues([
                            'nomor' => $record['nomor'],
                            'tgl_pernikahan' => tglIndonesia($record['tgl_pernikahan']),
                            'suami' => $record['suami'],
                            'lahir_suami' => tglIndonesia($record['lahir_suami']),
                            'ayah_suami' => $record['ayah_suami'],
                            'ibu_suami' => $record['ibu_suami'],
                            'istri' => $record['istri'],
                            'lahir_istri' => tglIndonesia($record['lahir_istri']),
                            'ayah_istri' => $record['ayah_istri'],
                            'ibu_istri' => $record['ibu_istri'],
                            'dilayani_oleh' => $record['dilayani_oleh'],
                            'tgl_surat' => tglIndonesia($record['tgl_surat']),
                            'photo' => $record['photo']
                        ]);
                        $doc = 'surat_nikah/' . str_replace('/', '-', $record['nomor']) . '.docx';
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
            'index' => Pages\ListSuratNikahs::route('/'),
            'create' => Pages\CreateSuratNikah::route('/create'),
            'edit' => Pages\EditSuratNikah::route('/{record}/edit'),
        ];
    }
}
