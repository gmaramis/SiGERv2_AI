<?php

namespace App\Filament\Resources\NewCommersResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AttendancesRelationManager extends RelationManager
{
    protected static string $relationship = 'attendances';

    public function form(Form $form): Form
    {
        return $form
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
                    ->relationship('newcomers', 'nama_lengkap')->searchable(),
                Forms\Components\Select::make('id_attendance_type')
                    ->label('Jenis Absen')
                    ->required()
                    ->relationship('attendance_type', 'name'),
                Forms\Components\Hidden::make('status')
                    ->default('Present'),
                // Forms\Components\Radio::make('status')
                //     ->options([
                //         'Present' => 'Present',
                //         'Absent' => 'Not Present',
                //     ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('status')
            ->columns([
                // Tables\Columns\TextColumn::make('newcomers.nama_lengkap')
                //     ->label('Pendatang Baru')
                //     ->numeric()
                //     ->sortable(),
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
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Absen Baru'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
