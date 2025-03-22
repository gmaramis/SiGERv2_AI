<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendancePbResource\Pages;
use App\Filament\Resources\AttendancePbResource\RelationManagers;
use App\Models\Anggota;
use App\Models\AttendancePb;
use App\Models\AttendanceType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AttendancePbResource extends Resource
{
    protected static ?string $model = AttendancePb::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document';
    protected static ?string $navigationGroup = 'Laporan';
    protected static ?string $pluralLabel = 'Laporan Absensi PB';
    protected static ?string $modelLabel = 'Laporan Absensi PB';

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
                            ->label('Waktu')
                            ->required(),
                        Forms\Components\Select::make('id_anggota')
                            ->label('Pendatang Baru')
                            ->required()
                            ->relationship('newcomers', 'nama_lengkap')
                            ->searchable(),
                        Forms\Components\Select::make('id_attendance_type')
                            ->label('Jenis Absen')
                            ->required()
                            ->relationship('attendance_type', 'name'),
                        Forms\Components\Hidden::make('status')
                            ->default('Present'),
                    ])->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('newcomers.nama_lengkap')
                    ->label('Pendatang Baru')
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
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                    // ->action(function (Collection $records) {
                    //     dd($records);
                    // })
                    ,
                ]),
            ])
            ->modifyQueryUsing(function (Builder $query) {
                $query->orderBy('id', 'desc');
            });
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
            'index' => Pages\ListAttendancePbs::route('/'),
            'create' => Pages\CreateAttendancePb::route('/create'),
            'view' => Pages\ViewAttendancePb::route('/{record}'),
            'edit' => Pages\EditAttendancePb::route('/{record}/edit'),
        ];
    }
}
