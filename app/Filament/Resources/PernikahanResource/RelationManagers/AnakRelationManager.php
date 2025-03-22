<?php

namespace App\Filament\Resources\PernikahanResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AnakRelationManager extends RelationManager
{
    protected static string $relationship = 'anak';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nama_anak1')
                    ->maxLength(255),
                Forms\Components\TextInput::make('nama_anak2')
                    ->maxLength(255),
                Forms\Components\TextInput::make('nama_anak3')
                    ->maxLength(255),
                Forms\Components\TextInput::make('nama_anak4')
                    ->maxLength(255),
                Forms\Components\TextInput::make('nama_anak5')
                    ->maxLength(255),
                Forms\Components\TextInput::make('nama_anak6')
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama_anak1')
            ->columns([
                Tables\Columns\TextColumn::make('nama_anak1'),
                Tables\Columns\TextColumn::make('nama_anak2'),
                Tables\Columns\TextColumn::make('nama_anak3'),
                Tables\Columns\TextColumn::make('nama_anak4'),
                Tables\Columns\TextColumn::make('nama_anak5'),
                Tables\Columns\TextColumn::make('nama_anak6'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Anak Baru'),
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
