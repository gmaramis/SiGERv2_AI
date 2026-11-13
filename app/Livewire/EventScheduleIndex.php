<?php

namespace App\Livewire;

use App\Models\EventSchedule;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class EventScheduleIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', EventSchedule::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = EventSchedule::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.event-schedule-index', ['schedules' => EventSchedule::with('event')->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%')->orWhereHas('event', fn ($query) => $query->where('event_title', 'like', '%'.$this->search.'%')))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Jadwal Kegiatan']); }
}
