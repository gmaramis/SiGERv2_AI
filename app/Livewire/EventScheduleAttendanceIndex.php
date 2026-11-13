<?php

namespace App\Livewire;

use App\Models\EventScheduleAttendance;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class EventScheduleAttendanceIndex extends Component
{
    use WithPagination; public string $search = '';
    public function mount(): void { $this->authorize('viewAny', EventScheduleAttendance::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = EventScheduleAttendance::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.event-schedule-attendance-index', ['records' => EventScheduleAttendance::with(['event_schedule.event', 'event_registration'])->when($this->search !== '', fn ($query) => $query->whereHas('event_registration', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))->orWhereHas('event_schedule', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%')))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Absen Kegiatan']); }
}
