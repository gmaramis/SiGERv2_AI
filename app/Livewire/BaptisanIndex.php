<?php

namespace App\Livewire;

use App\Models\Baptisan;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class BaptisanIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', Baptisan::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = Baptisan::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function print(int $id) { $record = Baptisan::findOrFail($id); $this->authorize('view', $record); return redirect('/cetak/baptisan/'.$record->id); }
    public function render(): View { return view('livewire.baptisan-index', ['baptisans' => Baptisan::with('anggota')->when($this->search !== '', fn ($query) => $query->where('no_suratb', 'like', '%'.$this->search.'%')->orWhere('nama', 'like', '%'.$this->search.'%'))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Surat Baptisan']); }
}
