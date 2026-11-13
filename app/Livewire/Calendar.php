<?php

namespace App\Livewire;

use App\Models\DailyPlanning;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class Calendar extends Component
{
    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole('super_admin') || $user->can('view_any_daily::planning')), 403);
    }

    public function render()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $events = DailyPlanning::query()
            ->where(function ($query) use ($user): void {
                if (! $user->hasRole('super_admin')) {
                    $query->where('id_user', $user->id);
                }
            })
            ->get()
            ->map(function (DailyPlanning $dailyPlanning) use ($user): array {
                $event = [
                    'id' => $dailyPlanning->id,
                    'title' => $dailyPlanning->plan,
                    'start' => $dailyPlanning->plan_date,
                    'end' => $dailyPlanning->plan_end,
                    'color' => match ($dailyPlanning->category) {
                        'warning' => '#eab308',
                        'success' => '#84cc16',
                        'info' => '#06b6d4',
                        'primary' => '#0ea5e9',
                        default => '#f43f5e',
                    },
                ];

                if ($user->can('update_daily::planning')) {
                    $event['url'] = url('/admin/daily-plannings/'.$dailyPlanning->id.'/edit');
                }

                return $event;
            })
            ->values();

        return view('livewire.calendar', compact('events'));
    }
}
