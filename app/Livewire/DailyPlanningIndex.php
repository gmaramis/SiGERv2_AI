<?php

namespace App\Livewire;

use App\Models\DailyPlanning;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class DailyPlanningIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', DailyPlanning::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = DailyPlanning::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { /** @var \App\Models\User $user */ $user = Auth::user(); $query = DailyPlanning::with('user'); if (! $user->hasRole('super_admin')) { $query->where('id_user', $user->id); } $query->when($this->search !== '', fn ($query) => $query->where('plan', 'like', '%'.$this->search.'%')); return view('livewire.daily-planning-index', ['plannings' => $query->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Rencana Harian']); }
}
