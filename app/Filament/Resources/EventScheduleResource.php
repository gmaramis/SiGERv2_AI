<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EventScheduleResource\Pages;
use App\Filament\Resources\EventScheduleResource\RelationManagers;
use App\Models\EventSchedule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EventScheduleResource extends Resource
{
    protected static ?string $model = EventSchedule::class;
    protected static ?string $navigationGroup = 'Kegiatan';
    protected static ?string $pluralLabel = 'Jadwal Kegiatan';
    protected static ?string $modelLabel = 'Jadwal Kegiatan';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-group';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Select::make('event_id')
                            ->label('Kegiatan')
                            ->required()
                            ->relationship('event', 'event_title'),
                        Forms\Components\TextInput::make('name')
                            ->label('Sesi')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TimePicker::make('schedule_start')
                            ->label('Mulai'),
                        Forms\Components\TimePicker::make('schedule_end')
                            ->label('Selesai'),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('event.event_title')
                    ->label('Kegiatan')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Sesi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('schedule_start')
                    ->label('Mulai'),
                Tables\Columns\TextColumn::make('schedule_end')
                    ->label('Selesai'),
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
            'index' => Pages\ListEventSchedules::route('/'),
            'create' => Pages\CreateEventSchedule::route('/create'),
            'edit' => Pages\EditEventSchedule::route('/{record}/edit'),
        ];
    }
}
