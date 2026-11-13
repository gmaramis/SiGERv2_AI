<?php

namespace App\Livewire;

use App\Models\DailyPlanning;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class DailyTaskReport extends Component
{
    public DailyPlanning $dailyPlanning;
    public array $tasksState = [];

    public function mount(DailyPlanning $dailyPlanning): void
    {
        $this->authorize('view', $dailyPlanning);
        $this->dailyPlanning = $dailyPlanning->load('tasks');
        foreach ($this->dailyPlanning->tasks as $task) {
            $this->tasksState[$task->id] = ['status' => $task->status ?? 'done', 'note' => $task->note ?? ''];
        }
    }

    public function save(): void
    {
        $this->authorize('update', $this->dailyPlanning);
        foreach ($this->dailyPlanning->tasks as $task) {
            $state = $this->tasksState[$task->id] ?? null;
            if (! $state) { continue; }
            if (in_array($state['status'], ['failed', 'partial'], true) && trim($state['note']) === '') {
                $this->addError('tasksState.'.$task->id.'.note', 'Catatan wajib diisi untuk status ini.');
                return;
            }
            $task->update(['status' => $state['status'], 'note' => $state['note']]);
        }
        session()->flash('success', 'Laporan berhasil disimpan.');
    }

    public function render(): View
    {
        return view('livewire.daily-task-report', ['planning' => $this->dailyPlanning])->layout('components.admin-layout', ['title' => 'Daily Report']);
    }
}
