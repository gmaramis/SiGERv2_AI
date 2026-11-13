<?php

namespace App\Livewire;

use App\Models\AttendancePb;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class AttendancePbIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', AttendancePb::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = AttendancePb::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.attendance-pb-index', ['attendances' => AttendancePb::with(['newcomers', 'attendance_type'])->when($this->search !== '', fn ($query) => $query->whereHas('newcomers', fn ($query) => $query->where('nama_lengkap', 'like', '%'.$this->search.'%'))->orWhereHas('attendance_type', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%')))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Absensi Pendatang Baru']); }
}
