<?php

namespace App\Livewire;

use App\Models\DailyPlanning;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class DailyPlanningForm extends Component
{
    public ?int $planningId = null;
    public string $plan_date = '';
    public string $plan_end = '';
    public function mount(?DailyPlanning $dailyPlanning = null): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (! $dailyPlanning?->exists) { $this->authorize('create', DailyPlanning::class); $this->plan_date = Carbon::today()->toDateString(); $this->plan_end = $this->plan_date; return; }
        $this->authorize('update', $dailyPlanning); $this->planningId = $dailyPlanning->id; $this->plan_date = $dailyPlanning->plan_date->toDateString(); $this->plan_end = $dailyPlanning->plan_end->toDateString();
    }
    protected function rules(): array { return ['plan_date' => ['required', 'date'], 'plan_end' => ['required', 'date', 'after_or_equal:plan_date']]; }
    public function save(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user(); $data = $this->validate(); $data['id_user'] = $user->id;
        if (! $this->planningId && DailyPlanning::where('id_user', $user->id)->whereDate('plan_date', Carbon::today())->exists()) { $this->addError('plan_date', 'Rencana harian untuk hari ini sudah ada.'); return; }
        if ($this->planningId) { $record = DailyPlanning::findOrFail($this->planningId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', DailyPlanning::class); DailyPlanning::create($data); }
        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/daily-plannings', navigate: true);
    }
    public function render(): View { return view('livewire.daily-planning-form')->layout('components.admin-layout', ['title' => $this->planningId ? 'Edit Rencana Harian' : 'Rencana Harian Baru']); }
}
