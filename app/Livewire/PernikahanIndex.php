<?php

namespace App\Livewire;

use App\Models\Pernikahan;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class PernikahanIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', Pernikahan::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = Pernikahan::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.pernikahan-index', ['pernikahans' => Pernikahan::with('anggota')->when($this->search !== '', fn ($query) => $query->where('no_kk', 'like', '%'.$this->search.'%')->orWhere('nm_keluarga', 'like', '%'.$this->search.'%')->orWhere('nm_pasangan', 'like', '%'.$this->search.'%'))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Pernikahan']); }
}
