<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TimeRequestResource\Pages;
use App\Filament\Resources\TimeRequestResource\RelationManagers;
use App\Models\Anggota;
use App\Models\TimeRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Notifications\Notification;

class TimeRequestResource extends Resource
{
    protected static ?string $model = TimeRequest::class;

    protected static ?string $navigationGroup = 'T.I.M.E';
    protected static ?string $pluralLabel = 'TIME Request';
    protected static ?string $modelLabel = 'TIME Request';
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('id_anggota')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('id_time')
                    ->required()
                    ->numeric(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('anggota.nama')
                    ->label('Jemaat')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('time.nama_time')
                    ->label('T.I.M.E')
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
                Tables\Actions\Action::make('Approve')
                    ->icon('heroicon-s-rocket-launch')
                    ->action(function ($record) {

                        $item = Anggota::findOrFail($record['id_anggota']);
                        $item->is_time = 'Ya';
                        $item->id_time = $record['id_time'];
                        $item->update();

                        $item = TimeRequest::findOrFail($record['id']);
                        $item->delete();

                        Notification::make()
                            ->title('Approved')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('Reject')
                    ->icon('heroicon-s-x-circle')
                    ->action(function ($record) {

                        $item = TimeRequest::findOrFail($record['id']);
                        $item->delete();

                        Notification::make()
                            ->title('Rejected')
                            ->danger()
                            ->send();
                    }),
                // Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListTimeRequests::route('/'),
            'create' => Pages\CreateTimeRequest::route('/create'),
            'edit' => Pages\EditTimeRequest::route('/{record}/edit'),
        ];
    }
}
