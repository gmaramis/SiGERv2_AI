<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\DailyPlanningResource;
use Filament\Forms;
use App\Models\DailyPlanning;
use Illuminate\Database\Eloquent\Model;
use Saade\FilamentFullCalendar\Widgets\FullCalendarWidget;
use Saade\FilamentFullCalendar\Actions;


class CalendarWidget extends FullCalendarWidget
{
    // public static ?string $navigationGroup = 'Rencana Harian';
    public Model | string | null $model = DailyPlanning::class;

    protected function headerActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->visible(auth()->user()->can('create_daily::planning'))
                ->label('Buat Rencana Harian'),
        ];
    }

    public function fetchEvents(array $fetchInfo): array
    {
        return DailyPlanning::where('plan_date', '>=', $fetchInfo['start'])
            ->where('plan_end', '<=', $fetchInfo['end'])
            ->where(function ($query) {
                if (auth()->user()->hasRole('super_admin')) {
                    return $query;
                } else {
                    return $query->where('id_user', auth()->user()->id);
                }
            })
            ->get()
            ->map(function (DailyPlanning $dailyPlanning) {
                $data = [
                    'id'    => $dailyPlanning->id,
                    'title' => $dailyPlanning->plan,
                    'start' => $dailyPlanning->plan_date,
                    'end'   => $dailyPlanning->plan_end,
                    'color' => $dailyPlanning->category === 'warning' ? '#eab308' : ($dailyPlanning->category === 'success' ? '#84cc16' : ($dailyPlanning->category === 'info' ? '#06b6d4' : ($dailyPlanning->category === 'primary' ? '#0ea5e9' : '#f43f5e'))),
                ];

                if (auth()->user()->can('update_daily::planning')) {
                    $data['url']   = DailyPlanningResource::getUrl('edit', ['record' => $dailyPlanning->id]);
                }

                return $data;
            })
            ->toArray();
    }

    public static function canView(): bool
    {
        return false;
    }

    public function getFormSchema(): array
    {
        return [
            Forms\Components\Section::make()
                ->schema([
                    Forms\Components\Hidden::make('id_user')
                        ->default(auth()->user()->id),
                    Forms\Components\DatePicker::make('plan_date')
                        ->label('Mulai tgl')
                        ->required(),
                    Forms\Components\DatePicker::make('plan_end')
                        ->label('s/d tgl')
                        ->required(),
                    Forms\Components\TextInput::make('plan')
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
                        ->label('Warnan label')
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
        ];
    }

    public function eventDidMount(): string
    {
        return <<<JS
        function({ event, timeText, isStart, isEnd, isMirror, isPast, isFuture, isToday, el, view }){
            el.setAttribute("x-tooltip", "tooltip");
            el.setAttribute("x-data", "{ tooltip: '"+event.title+"' }");
        }
    JS;
    }
}
