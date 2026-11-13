<?php

namespace App\Livewire;

use App\Models\Bidang;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class BidangIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Bidang::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $bidang = Bidang::findOrFail($id);
        $this->authorize('delete', $bidang);
        $bidang->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success');
    }

    public function render(): View
    {
        $bidangs = Bidang::query()
            ->when($this->search !== '', fn ($query) => $query->where('nama', 'like', '%'.$this->search.'%'))
            ->latest('id')
            ->paginate(15);

        return view('livewire.bidang-index', compact('bidangs'))->layout('components.admin-layout', ['title' => 'Bidang']);
    }
}
