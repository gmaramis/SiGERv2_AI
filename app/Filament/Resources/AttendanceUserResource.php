<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceUserResource\Pages;
use App\Filament\Resources\AttendanceUserResource\RelationManagers;
use App\Models\AttendanceType;
use App\Models\AttendanceUser;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AttendanceUserResource extends Resource
{
    protected static ?string $model = AttendanceUser::class;

    protected static ?string $navigationGroup = 'Laporan';
    protected static ?string $pluralLabel = 'Laporan Absensi Staff';
    protected static ?string $modelLabel = 'Laporan Absensi Staff';

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\DatePicker::make('attendance_date')
                            ->label('Tanggal')
                            ->required(),
                        Forms\Components\TimePicker::make('attendance_time')
                            ->label('Jam')
                            ->required(),
                        Forms\Components\Select::make('id_user')
                            ->label('Staff')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->relationship('user', 'name'),
                        Forms\Components\Select::make('id_attendance_type')
                            ->label('Jenis Absen')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->relationship('attendance_type', 'name'),
                        Forms\Components\Hidden::make('status')
                            ->default('Present'),
                        // Forms\Components\Radio::make('status')
                        //     ->options([
                        //         'Present' => 'Present',
                        //         'Absent' => 'Not Present',
                        //     ])
                        //     ->default('Present')
                        //     ->required(),
                    ])->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Staff')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('attendance_type.name')
                    ->label('Jenis Absen')
                    ->numeric()
                    ->sortable(),
                // Tables\Columns\TextColumn::make('status'),
                Tables\Columns\TextColumn::make('attendance_date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('attendance_time')
                    ->label('Jam'),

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
            'index' => Pages\ListAttendanceUsers::route('/'),
            'create' => Pages\CreateAttendanceUser::route('/create'),
            'view' => Pages\ViewAttendanceUser::route('/{record}'),
            'edit' => Pages\EditAttendanceUser::route('/{record}/edit'),
        ];
    }
}
