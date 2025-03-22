<?php

namespace App\Filament\Resources\JadwalResource\Pages;

use App\Filament\Resources\JadwalResource;
use App\Models\Jadwal;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListJadwals extends ListRecords
{
    protected static string $resource = JadwalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Jadwal Baru')
                ->disabled(!in_array(now()->dayOfWeek(), [1, 2])),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'terlaksana';
    }

    public function getTabs(): array
    {

        $arr = auth()->user()->times;

        $where = [];
        foreach ($arr as $a) {
            $where[] = $a->id;
        }

        return [
            'all' => Tab::make('Semua'),
            'draft' => Tab::make('Draft')
                ->icon('heroicon-m-user-group')
                ->badge(Jadwal::query()->where('status', '0')->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '0')),
            'terlaksana' => Tab::make('Terlaksana')
                ->icon('heroicon-m-user-group')
                ->badge(Jadwal::query()->where('status', '1')->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '1')),
            'gagal' => Tab::make('Gagal')
                ->icon('heroicon-m-bars-arrow-up')
                ->badge(Jadwal::query()->where('status', '2')->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '2')),
        ];
    }
}
