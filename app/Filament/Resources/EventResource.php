<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EventResource\Pages;
use App\Filament\Resources\EventResource\RelationManagers;
use App\Models\Event;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;


    protected static ?string $navigationGroup = 'Kegiatan';
    protected static ?string $pluralLabel = 'Kegiatan';
    protected static ?string $modelLabel = 'Kegiatan';


    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Kegiatan')
                    ->schema([
                        Forms\Components\TextInput::make('event_title')
                            ->label('Kegiatan')
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('event_date')
                            ->label('Tanggal'),
                        Forms\Components\TimePicker::make('event_time')
                            ->label('Waktu'),
                        Forms\Components\TextInput::make('event_location')
                            ->label('Lokasi')
                            ->maxLength(255),
                        Forms\Components\Textarea::make('event_description')
                            ->label('Deskripsi')
                            ->columnSpanFull(),
                        Forms\Components\DatePicker::make('event_start')
                            ->label('Mulai'),
                        Forms\Components\DatePicker::make('event_end')
                            ->label('Selesai'),
                        Forms\Components\FileUpload::make('photo')
                            ->columnSpanFull()
                            ->directory('assets/events'),

                    ])->columns(2),
                Forms\Components\Section::make('Template ID Card')
                    ->schema([
                        Forms\Components\FileUpload::make('card_template')
                            ->columnSpanFull()
                            ->label('Template ID Card')
                            ->directory('assets/events'),
                        // Forms\Components\TextInput::make('card_name_x')
                        //     ->maxLength(255),
                        // Forms\Components\TextInput::make('card_name_y')
                        //     ->maxLength(255),
                        // Forms\Components\TextInput::make('card_qrcode_x')
                        //     ->maxLength(255),
                        // Forms\Components\TextInput::make('card_qrcode_y')
                        //     ->maxLength(255),
                        // Forms\Components\TextInput::make('card_photo_x')
                        //     ->maxLength(255),
                        // Forms\Components\TextInput::make('card_photo_y')
                        //     ->maxLength(255),
                        Forms\Components\TextInput::make('card_qrcode_size')
                            ->label('Ukuran QRCode')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('card_photo_size')
                            ->label('Ukuran Photo')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('card_font_size')
                            ->label('Ukuran Font')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('card_font_color')
                            ->label('Warna Font')
                            ->maxLength(255),
                    ])->columns(2),
                Forms\Components\Section::make('Template Sertifikat')
                    ->schema([
                        Forms\Components\FileUpload::make('certificate_template')
                            ->columnSpanFull()
                            ->directory('assets/events'),
                        // Forms\Components\TextInput::make('cert_name_x')
                        //     ->maxLength(255),
                        // Forms\Components\TextInput::make('cert_name_y')
                        //     ->maxLength(255),
                        // Forms\Components\TextInput::make('cert_qrcode_x')
                        //     ->maxLength(255),
                        // Forms\Components\TextInput::make('cert_qrcode_y')
                        //     ->maxLength(255),
                        // Forms\Components\TextInput::make('cert_photo_x')
                        //     ->maxLength(255),
                        // Forms\Components\TextInput::make('cert_photo_y')
                        //     ->maxLength(255),
                    ])->columns(2),
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Radio::make('category')
                            ->required()
                            ->options([
                                'primary' => 'Primary',
                                'info' => 'Info',
                                'success' => 'Success',
                                'danger' => 'Danger',
                            ])
                            ->inline()
                            ->default('primary'),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('event_title')
                    ->label('Kegiatan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('event_date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('event_time')
                    ->label('Waktu'),
                Tables\Columns\TextColumn::make('event_location')
                    ->label('Lokasi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('event_start')
                    ->label('Mulai')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('event_end')
                    ->label('Selesai')
                    ->date()
                    ->sortable(),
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
                Tables\Actions\Action::make('Card Setting')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->url(fn (Event $record): string => '/setting-card?id=' . $record->id)
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(function (Builder $query) {
                return $query->orderBy('id', 'desc');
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
            'index' => Pages\ListEvents::route('/'),
            'create' => Pages\CreateEvent::route('/create'),
            'edit' => Pages\EditEvent::route('/{record}/edit'),
        ];
    }
}
