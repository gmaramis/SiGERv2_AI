<?php

namespace App\Livewire;

use App\Models\Attendance;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class AttendanceIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', Attendance::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = Attendance::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View
    {
        $attendances = Attendance::with(['anggota', 'attendance_type'])->when($this->search !== '', fn ($query) => $query->whereHas('anggota', fn ($query) => $query->where('nama', 'like', '%'.$this->search.'%'))->orWhereHas('attendance_type', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%')))->latest('id')->paginate(15);
        return view('livewire.attendance-index', compact('attendances'))->layout('components.admin-layout', ['title' => 'Absensi Jemaat']);
    }
}
