<?php

namespace App\Livewire;

use App\Models\Laporan;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class LaporanIndex extends Component
{
    use WithPagination; public string $search = '';
    public function mount(): void { $this->authorize('viewAny', Laporan::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = Laporan::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.laporan-index', ['laporans' => Laporan::with(['jadwal', 'pendatang_baru'])->when($this->search !== '', fn ($query) => $query->where('nm_pelayan', 'like', '%'.$this->search.'%')->orWhereHas('jadwal', fn ($query) => $query->where('no_jadwal', 'like', '%'.$this->search.'%'))->orWhereHas('pendatang_baru', fn ($query) => $query->where('nama_lengkap', 'like', '%'.$this->search.'%')))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Laporan Kunjungan PB']); }
}
