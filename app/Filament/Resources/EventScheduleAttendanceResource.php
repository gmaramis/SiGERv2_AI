<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EventScheduleAttendanceResource\Pages;
use App\Filament\Resources\EventScheduleAttendanceResource\RelationManagers;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventSchedule;
use App\Models\EventScheduleAttendance;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EventScheduleAttendanceResource extends Resource
{
    protected static ?string $model = EventScheduleAttendance::class;
    protected static ?string $navigationGroup = 'Kegiatan';
    protected static ?string $pluralLabel = 'Absen Kegiatan';
    protected static ?string $modelLabel = 'Absen Kegiatan';
    protected static ?string $navigationIcon = 'heroicon-o-qr-code';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\DatePicker::make('attendance_date')
                            ->default(now())
                            ->label('Tanggal'),
                        Forms\Components\TimePicker::make('attendance_time')
                            ->default(now())
                            ->label('Waktu'),
                        Forms\Components\Select::make('event_id')
                            ->label('Kegiatan')
                            ->required()
                            ->live()
                            ->preload()
                            ->searchable()
                            ->options(Event::all()->pluck('event_title', 'id')),
                        Forms\Components\Select::make('event_schedule_id')
                            ->label('Sesi')
                            ->required()
                            ->live()
                            ->preload()
                            ->searchable()
                            ->options(function (?EventScheduleAttendance $record, Get $get, Forms\Set $set) {
                                if (!empty($record) && empty($get('event_id'))) {
                                    $set('event_id', $record->event_schedule->event->id);
                                }
                                return EventSchedule::where('event_id', $get('event_id'))->get()->pluck('name', 'id');
                            }),
                        Forms\Components\Select::make('event_registration_id')
                            ->label('Peserta')
                            ->required()
                            ->preload()
                            ->searchable()
                            ->options(fn(Get $get) => EventRegistration::where('event_id', $get('event_id'))->get()->pluck('name', 'id')),

                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('event_schedule.event.event_title')
                    ->label('Kegiatan')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('event_schedule.name')
                    ->label('Sesi')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('event_registration.name')
                    ->label('Register')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('attendance_date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('attendance_time')
                    ->label('Waktu'),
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
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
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
            'index' => Pages\ListEventScheduleAttendances::route('/'),
            'create' => Pages\CreateEventScheduleAttendance::route('/create'),
            'edit' => Pages\EditEventScheduleAttendance::route('/{record}/edit'),
        ];
    }
}
