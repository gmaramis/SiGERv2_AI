<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DailyPlanningResource\Pages;
use App\Filament\Resources\DailyPlanningResource\RelationManagers;
use App\Models\DailyPlanning;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DailyPlanningResource extends Resource
{
    protected static ?string $model = DailyPlanning::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationGroup = 'Rencana Harian';
    protected static ?string $pluralLabel = 'Rencana Harian';
    protected static ?string $modelLabel = 'Rencana Harian';

    // protected static bool $shouldRegisterNavigation = false;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\DatePicker::make('plan_date')
                            ->label('Mulai tgl')
                            ->required(),
                        Forms\Components\DatePicker::make('plan_end')
                            ->label('s/d tgl')
                            ->required(),
                        Forms\Components\Textarea::make('plan')
                            ->label('Rencana')
                            ->columnSpanFull()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TimePicker::make('time_start')
                            ->label('Mulai jam')
                            ->required(),
                        Forms\Components\TimePicker::make('time_end')
                            ->label('s/d jam')
                            ->required(),
                        Forms\Components\ToggleButtons::make('category')
                            ->label('Warna label')
                            ->required()
                            ->inline()
                            ->colors([
                                'success' => 'success',
                                'warning' => 'warning',
                                'danger' => 'danger',
                                'info' => 'info',
                                'primary' => 'primary'
                            ])
                            ->options([
                                'success' => 'success',
                                'warning' => 'warning',
                                'danger' => 'danger',
                                'info' => 'info',
                                'primary' => 'primary'
                            ])
                            ->default('info'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('plan_date')
                    ->label('Mulai tgl')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('plan_end')
                    ->label('s/d tgl')
                    ->date()
                    ->sortable(),
                // Tables\Columns\TextColumn::make('plan')
                //     ->searchable(),
                Tables\Columns\TextColumn::make('time_start')
                    ->label('Mulai jam'),
                Tables\Columns\TextColumn::make('time_end')
                    ->label('s/d jam'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Staff')
                    ->numeric()
                    ->sortable(),
                // Tables\Columns\TextColumn::make('category')
                //     ->badge()
                //     ->color(function (DailyPlanning $record) {
                //         $category = $record->category;
                //         if ($category == 'success') {
                //             return 'primay';
                //         } elseif ($category == 'warning') {
                //             return 'warning';
                //         } elseif ($category == 'danger') {
                //             return 'danger';
                //         } elseif ($category == 'info') {
                //             return 'info';
                //         } else {
                //             return 'primary';
                //         }
                //     })
                //     ->searchable(),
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
            ->modifyQueryUsing(function (Builder $query): Builder {
                if (auth()->user()->can('view_any_daily::planning')) {
                    return $query;
                } else {
                    return $query->where('id_user', auth()->user()->id)->orderBy('id', 'desc');
                }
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
            'index' => Pages\ListDailyPlannings::route('/'),
            'create' => Pages\CreateDailyPlanning::route('/create'),
            'edit' => Pages\EditDailyPlanning::route('/{record}/edit'),
        ];
    }
}
