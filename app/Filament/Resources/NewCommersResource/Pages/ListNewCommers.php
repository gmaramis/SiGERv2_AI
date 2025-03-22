<?php

namespace App\Filament\Resources\NewCommersResource\Pages;

use App\Filament\Resources\NewCommersResource;
use App\Models\NewCommers;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms;

class ListNewCommers extends ListRecords
{
    protected static string $resource = NewCommersResource::class;

    protected function getHeaderActions(): array
    {
        return [

Actions\Action::make('Cetak')
                ->color('success')
                ->slideOver()
                ->action(function ($data) {
                    redirect('/cetak/pendatang_baru?is_layani=' . $data['is_layani'] . '&tgl_lahir=' . $data['tgl_lahir']);
                })
                ->form([
                    Forms\Components\Section::make('')
                        ->schema([
                            Forms\Components\Select::make('is_layani')
                                ->searchable()
                                ->preload()
                                ->label('Ingin dilayani')
                                ->options([
                                    '0' => 'Tidak',
                                    '1' => 'Ya'
                                ]),
                            Forms\Components\Select::make('tgl_lahir')
                                ->label('Tgl. Lahir')
                                ->options([
                                    '01' => 'Januari',
                                    '02' => 'Februari',
                                    '03' => 'Maret',
                                    '04' => 'April',
                                    '05' => 'Mei',
                                    '06' => 'Juni',
                                    '07' => 'Juli',
                                    '08' => 'Agustus',
                                    '09' => 'September',
                                    '10' => 'Oktober',
                                    '11' => 'November',
                                    '12' => 'Desember'
                                ]),
                        ])->columns(2)
                ])
                ->icon('heroicon-o-printer'),
            Actions\CreateAction::make()
                ->label('Pendatang Baru'),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'ingin_dilayani';
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'ingin_dilayani' => Tab::make('Ingin dilayani')
                ->icon('heroicon-m-check-circle')
                ->badge(NewCommers::query()->where('is_layani', 1)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_layani', 1)),
            'tidak_ingin_dilayani' => Tab::make('Tidak ingin dilayani')
                ->icon('heroicon-m-no-symbol')
                ->badge(NewCommers::query()->where('is_layani', 0)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_layani', 0)),
        ];
    }
}
