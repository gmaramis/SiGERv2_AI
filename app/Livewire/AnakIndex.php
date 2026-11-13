<?php

namespace App\Livewire;

use App\Models\Anak;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class AnakIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Anak::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $anak = Anak::findOrFail($id);
        $this->authorize('delete', $anak);
        $anak->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success');
    }

    public function render(): View
    {
        $anaks = Anak::query()
            ->with('pernikahan')
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($query): void {
                    $query->whereHas('pernikahan', fn ($query) => $query->where('nm_keluarga', 'like', '%'.$this->search.'%'))
                        ->orWhere('nama_anak1', 'like', '%'.$this->search.'%')
                        ->orWhere('nama_anak2', 'like', '%'.$this->search.'%')
                        ->orWhere('nama_anak3', 'like', '%'.$this->search.'%')
                        ->orWhere('nama_anak4', 'like', '%'.$this->search.'%')
                        ->orWhere('nama_anak5', 'like', '%'.$this->search.'%')
                        ->orWhere('nama_anak6', 'like', '%'.$this->search.'%');
                });
            })
            ->latest('id')
            ->paginate(15);

        return view('livewire.anak-index', compact('anaks'))->layout('components.admin-layout', ['title' => 'Anak']);
    }
}
