<?php

namespace App\Livewire;

use App\Models\AttendanceUser;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class AttendanceUserIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', AttendanceUser::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = AttendanceUser::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View
    {
        $attendances = AttendanceUser::with(['user', 'attendance_type'])->when($this->search !== '', fn ($query) => $query->whereHas('user', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))->orWhereHas('attendance_type', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%')))->latest('id')->paginate(15);
        return view('livewire.attendance-user-index', compact('attendances'))->layout('components.admin-layout', ['title' => 'Absensi Staff']);
    }
}
