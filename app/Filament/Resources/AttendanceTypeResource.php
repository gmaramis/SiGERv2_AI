<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceTypeResource\Pages;
use App\Filament\Resources\AttendanceTypeResource\RelationManagers;
use App\Models\AttendanceType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Eloquent\Builder;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\File;

class AttendanceTypeResource extends Resource
{
    protected static ?string $model = AttendanceType::class;

    protected static ?string $navigationGroup = 'Referensi';
    protected static ?string $navigationIcon = 'heroicon-o-puzzle-piece';
    protected static ?string $pluralLabel = 'Jenis Absen';
    protected static ?string $modelLabel = 'Jenis Absen';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->live(debounce: 500)
                            ->afterStateUpdated(fn(callable $set, Get $get) => $set('slug', Str::slug($get('name'))))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('slug')
                            ->required()
                            ->maxLength(255),
                        // Forms\Components\FileUpload::make('qrcode')
                        //     ->required()
                        //     ->directory('images/qrcode'),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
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
            ->description('Apabila QRCode Not Found, silahkan edit datanya. QRCode digenerate otomatis')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\Action::make('QRCode')
                    ->icon('heroicon-s-qr-code')
                    // ->url(fn($record) => '/assets/qrcode/' . $record->qrcode . '.png')
                    ->action(function ($record) {
                        // dd($record);
                        $qrcode = $record->qrcode;
                        if ((date('Y-m-d', strtotime($record->expired)) < date('Y-m-d')) || (!File::exists(public_path('assets/qrcode/' . $record->qrcode)))) {
                            // dd($record);
                            $qrcode = "";
                            $uniqid = 'DzBQwWQkYHP7Sk5Pt3nu5OAOimFbgdDAPo40peSdCJ7nGn297dyBu1kndlskBcRkXC8HUhOOQIBimgYKKcY2DXtQp2u5beXv5BoC-';
                            $uniqid .= Str::random(100);
                            $writer = new PngWriter();
                            $qrCode = QrCode::create($uniqid)
                                ->setEncoding(new Encoding('UTF-8'))
                                ->setErrorCorrectionLevel(ErrorCorrectionLevel::Low)
                                ->setSize(300)
                                ->setMargin(10)
                                ->setRoundBlockSizeMode(RoundBlockSizeMode::Margin)
                                ->setForegroundColor(new Color(0, 0, 0))
                                ->setBackgroundColor(new Color(255, 255, 255));

                            $result = $writer->write($qrCode);

                            //cek direktori kalau ada
                            if (!File::exists(public_path('assets/qrcode'))) {
                                File::makeDirectory(public_path('assets/qrcode'), $mode = 0777, true, true);
                            }

                            $result->saveToFile(public_path("assets/qrcode/$uniqid.png"));
                            if (File::exists(public_path('assets/qrcode/' . $record->qrcode . '.png'))) {
                                File::delete(public_path('assets/qrcode/' . $record->qrcode . '.png'));
                            }

                            // dd(public_path("assets/qrcode/$uniqid.png"));

                            $record->qrcode = $uniqid;
                            $record->expired = date('Y-m-d', strtotime(' +365 day')) . ' ' . date('H:i:s');
                            $record->update();

                            // dd($uniqid);
                            $qrcode = $uniqid;
                        }
                        // dd($qrcode);
                        return redirect('/assets/qrcode/' . $qrcode. '.png');
                    }),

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
            'index' => Pages\ListAttendanceTypes::route('/'),
            'create' => Pages\CreateAttendanceType::route('/create'),
            'edit' => Pages\EditAttendanceType::route('/{record}/edit'),
        ];
    }
}
