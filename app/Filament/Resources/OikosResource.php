<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OikosResource\Pages;
use App\Filament\Resources\OikosResource\RelationManagers;
use App\Filament\Resources\OikosResource\RelationManagers\JurnalOikosRelationManager;
use App\Filament\Resources\OikosResource\RelationManagers\OikosRelationManager;
use App\Models\Anggota;
use App\Models\Oikos;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OikosResource extends Resource
{
    protected static ?string $model = Oikos::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Rencana Harian';
    protected static ?string $pluralLabel = 'OIKOS';
    protected static ?string $moelLabel = 'OIKOS';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Select::make('id_anggota')
                            ->hint('Jika bukan anggota, dilewati saja')
                            ->searchable()
                            ->preload()
                            ->live(debounce: 500)
                            ->afterStateUpdated(function (callable $set, Get $get) {
                                $anggota = Anggota::find($get('id_anggota'));
                                $set('nama', $anggota->nama ?? null);
                            })
                            ->relationship('anggota', 'nama', function (Builder $query) {
                                $arr = auth()->user()->times;

                                $where = [];
                                foreach ($arr as $a) {
                                    $where[] = $a->id;
                                }

                                if (auth()->user()->can('view_oikos')) {
                                    if (auth()->user()->hasRole(['Leaders', 'Partners', 'Orang Tua Rohani'])) {
                                        $query->whereIn('id_time', $where);
                                    }
                                }

                                // return $query;
                            }),
                        Forms\Components\TextInput::make('nama')
                            ->label('Nama OIKOS')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Radio::make('pergumulan')
                            ->columnSpanFull()
                            ->label('Kebutuhan dan Pergumulan yang dihadapi OIKOS')
                            ->options([
                                'a' => 'A. Keluarga',
                                'b' => 'B. Pekerjaan',
                                'c' => 'C. Keuangan',
                                'd' => 'D. Penyakit',
                                'e' => 'E. dll',
                            ])
                            ->live()
                            ->default('a'),
                        Forms\Components\Textarea::make('dll')
                            ->label('Pergumulan lainnya')
                            ->hint('Diisi apabila yang dipilih dll')
                            ->hidden(fn(Get $get) => $get('pergumulan') !== 'e')
                            ->maxLength(255),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // Tables\Columns\TextColumn::make('id_user')
                //     ->numeric()
                //     ->sortable(),
                Tables\Columns\TextColumn::make('nama')
                    ->searchable(),
                Tables\Columns\TextColumn::make('pergumulan')
                    ->formatStateUsing(function ($state) {
                        return $state == 'a' ? 'A. Keluarga' : ($state == 'b' ? 'B. Pekerjaan' : ($state == 'c' ? 'C. Keuangan' : ($state == 'd' ? 'D. Penyakit' : 'E. dll')));
                    }),
                Tables\Columns\TextColumn::make('dll')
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
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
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

                if (auth()->user()->can('view_oikos')) {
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
            JurnalOikosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOikos::route('/'),
            'create' => Pages\CreateOikos::route('/create'),
            'view' => Pages\ViewOikos::route('/{record}'),
            'edit' => Pages\EditOikos::route('/{record}/edit'),
        ];
    }
}
