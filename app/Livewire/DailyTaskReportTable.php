<?php

namespace App\Livewire;

use App\Models\DailyPlanning;
use App\Models\DailyTask;
use Livewire\Component;

class DailyTaskReportTable extends Component
{
    public DailyPlanning $dailyPlanning;

    public function render()
    {
        return view('livewire.daily-task-report-table', [
            'tasks' => DailyTask::where('daily_planning_id', $this->dailyPlanning->id)->get(),
        ]);
    }
}
