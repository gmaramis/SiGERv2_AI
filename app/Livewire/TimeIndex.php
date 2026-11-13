<?php

namespace App\Livewire;

use App\Models\Time;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class TimeIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', Time::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = Time::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.time-index', ['times' => Time::where('nama_time', 'like', '%'.$this->search.'%')->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'TIME']); }
}
