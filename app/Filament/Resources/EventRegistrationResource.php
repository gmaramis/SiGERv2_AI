<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EventRegistrationResource\Pages;
use App\Models\Anggota;
use App\Models\Bidang;
use App\Models\Event;
use App\Models\EventRegistration;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;


class EventRegistrationResource extends Resource
{
    protected static ?string $model = EventRegistration::class;
    protected static ?string $navigationGroup = 'Kegiatan';
    protected static ?string $pluralLabel = 'Registrasi Kegiatan';
    protected static ?string $modelLabel = 'Registrasi Kegiatan ';

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Select::make('event_id')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->relationship('event', 'event_title'),
                        Forms\Components\Select::make('id_anggota')
                            ->label('Peserta')
                            ->searchable()
                            ->preload()
                            ->columnSpanFull()
                            ->live(debounce: 500)
                            ->afterStateUpdated(function (callable $set, Get $get) {
                                $anggota = Anggota::find($get('id_anggota'));
                                $set('name', $anggota->nama ?? null);
                                $set('email', $anggota->email ?? null);
                                $set('telpon', $anggota->no_telp ?? null);
                            })
                            ->relationship('anggota', 'nama'),
                        Forms\Components\TextInput::make('name')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('telpon')
                            ->tel()
                            ->maxLength(255),
                        Forms\Components\Select::make('id_bidang')
                            ->searchable()
                            ->preload()
                            ->live(debounce: 500)
                            ->afterStateUpdated(function (callable $set, Get $get) {
                                $bidang = Bidang::find($get('id_bidang'));
                                $set('bidang', $bidang->nama ?? null);
                            })
                            ->relationship('bidang', 'nama'),
                        Forms\Components\TextInput::make('bidang')
                            ->maxLength(255),
                        Forms\Components\FileUpload::make('photo')
                            ->image()
                            ->columnSpanFull()
                            ->directory('assets/event_registrations')
                            ->maxSize(1024), // 5MB(255),
                        Forms\Components\Hidden::make('qrcode'),
                    ])->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('event.event_title')
                    // ->description(fn(EventRegistration $record): string => $record->event->event_description ?? null)
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('telpon')
                    ->searchable(),
                Tables\Columns\TextColumn::make('bidang')
                    ->searchable(),
                Tables\Columns\ImageColumn::make('photo')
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
                Tables\Actions\Action::make('ID Card')
                    ->icon('heroicon-o-document-text')
                    ->url(function (EventRegistration $record): string {
                        return "/api/card/" . $record->id;
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(fn(Builder $query): Builder => $query->orderBy('id', 'desc'));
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
            'index' => Pages\ListEventRegistrations::route('/'),
            'create' => Pages\CreateEventRegistration::route('/create'),
            'edit' => Pages\EditEventRegistration::route('/{record}/edit'),
        ];
    }
}
