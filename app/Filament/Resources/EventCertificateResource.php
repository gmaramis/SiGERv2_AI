<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EventCertificateResource\Pages;
use App\Filament\Resources\EventCertificateResource\RelationManagers;
use App\Models\Event;
use App\Models\EventCertificate;
use App\Models\EventRegistration;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;

class EventCertificateResource extends Resource
{
    protected static ?string $model = EventCertificate::class;
    protected static ?string $navigationGroup = 'Kegiatan';
    protected static ?string $pluralLabel = 'Sertifikat Kegiatan';
    protected static ?string $modelLabel = 'Sertifikat Kegiatan';
    protected static ?string $navigationIcon = 'heroicon-o-document';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('nomor')
                            ->default('E-' . now()->format('ymd') . '-' . mt_rand(10000, 99999))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('event_id')
                            ->label('Kegiatan')
                            ->required()
                            ->preload()
                            ->searchable()
                            ->live()
                            ->options(Event::all()->pluck('event_title', 'id'))
                            ->afterStateUpdated(fn(callable $set) => $set('event_registration_id', null)),
                        Forms\Components\Select::make('event_registration_id')
                            ->label('Register')
                            ->unique()
                            ->required()
                            ->preload()
                            ->searchable()
                            ->options(function (?EventCertificate $record, Get $get, Forms\Set $set) {
                                if (!empty($record) && empty($get('event_id'))) {
                                    $set('event_id', $record->event_registration->event->id);
                                }
                                return EventRegistration::where('event_id', $get('event_id'))->get()->pluck('name', 'id');
                            }),

                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                Tables\Columns\TextColumn::make('nomor')
                    ->searchable(),
                Tables\Columns\TextColumn::make('event_registration.name')
                    ->label('Nama')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('event_registration.event.event_title')
                    ->description(fn(EventCertificate $record) => $record->event_registration->event->event_description ?? null)
                    ->label('Event')
                    ->numeric()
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
                Tables\Actions\Action::make('Sertifikat')
                    ->icon('heroicon-s-arrow-down-tray')
                    ->url(function (EventCertificate $record) {
                        $event_registration = EventRegistration::find($record->event_registration_id);
                        if (empty($event_registration)) {
                            return null;
                        } else {
                            return "/api/certificate/" . $event_registration->id;
                        }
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
            'index' => Pages\ListEventCertificates::route('/'),
            'create' => Pages\CreateEventCertificate::route('/create'),
            'edit' => Pages\EditEventCertificate::route('/{record}/edit'),
        ];
    }
}
