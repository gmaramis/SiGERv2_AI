<?php

namespace App\Filament\Resources\JadwalAjResource\Pages;

use App\Filament\Resources\JadwalAjResource;
use App\Models\JadwalAj;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;
use Closure;

class ListJadwalAjs extends ListRecords
{
    protected static string $resource = JadwalAjResource::class;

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
                ->badge(JadwalAj::query()->where('status', '0')->whereHas('anggota', function ($query) use ($where) {
                    auth()->user()->hasRole(['Leaders', 'Partners']) && $query->whereIn('id_time', $where);
                })->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '0')->whereHas('anggota', function ($query) use ($where) {
                    auth()->user()->hasRole(['Leaders', 'Partners']) && $query->whereIn('id_time', $where);
                })),
            'terlaksana' => Tab::make('Terlaksana')
                ->icon('heroicon-m-user-group')
                ->badge(JadwalAj::query()->where('status', '1')->whereHas('anggota', function ($query) use ($where) {
                    auth()->user()->hasRole(['Leaders', 'Partners']) && $query->whereIn('id_time', $where);
                })->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '1')->whereHas('anggota', function ($query) use ($where) {
                    auth()->user()->hasRole(['Leaders', 'Partners']) && $query->whereIn('id_time', $where);
                })),
            'gagal' => Tab::make('Gagal')
                ->icon('heroicon-m-bars-arrow-up')
                ->badge(JadwalAj::query()->where('status', '2')->whereHas('anggota', function ($query) use ($where) {
                    auth()->user()->hasRole(['Leaders', 'Partners']) && $query->whereIn('id_time', $where);
                })->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '2')->whereHas('anggota', function ($query) use ($where) {
                    auth()->user()->hasRole(['Leaders', 'Partners']) && $query->whereIn('id_time', $where);
                })),


        ];
    }
}
