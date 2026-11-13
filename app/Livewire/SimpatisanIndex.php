<?php

namespace App\Livewire;

use App\Models\Simpatisan;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class SimpatisanIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', Simpatisan::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = Simpatisan::where('stat_anggota', 'Simpatisan')->findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.simpatisan-index', ['simpatisans' => Simpatisan::with(['time', 'kelas'])->where('stat_anggota', 'Simpatisan')->when($this->search !== '', fn ($query) => $query->where('nama', 'like', '%'.$this->search.'%')->orWhere('email', 'like', '%'.$this->search.'%'))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Simpatisan']); }
}
