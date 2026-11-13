<?php

namespace App\Livewire;

use App\Models\SuratPenyerahanAnak;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class SuratPenyerahanAnakIndex extends Component
{
    use WithPagination; public string $search = '';
    public function mount(): void { $this->authorize('viewAny', SuratPenyerahanAnak::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = SuratPenyerahanAnak::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.surat-penyerahan-anak-index', ['records' => SuratPenyerahanAnak::when($this->search !== '', fn ($query) => $query->where('nomor', 'like', '%'.$this->search.'%')->orWhere('nama_anak', 'like', '%'.$this->search.'%'))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Surat Penyerahan Anak']); }
}
