<?php

namespace App\Livewire;

use App\Models\Kunjungan;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class KunjunganIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', Kunjungan::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = Kunjungan::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.kunjungan-index', ['kunjungans' => Kunjungan::when($this->search !== '', fn ($query) => $query->where('nm_pelayan', 'like', '%'.$this->search.'%')->orWhere('laporan', 'like', '%'.$this->search.'%')->orWhere('id_pb', 'like', '%'.$this->search.'%'))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Pendatang Baru']); }
}
