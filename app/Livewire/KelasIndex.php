<?php

namespace App\Livewire;

use App\Models\Kelas;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class KelasIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Kelas::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $kelas = Kelas::findOrFail($id);
        $this->authorize('delete', $kelas);
        $kelas->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success');
    }

    public function render(): View
    {
        $kelass = Kelas::query()
            ->when($this->search !== '', fn ($query) => $query->where('nama', 'like', '%'.$this->search.'%'))
            ->latest('id')
            ->paginate(15);

        return view('livewire.kelas-index', compact('kelass'))->layout('components.admin-layout', ['title' => 'Kelas']);
    }
}
