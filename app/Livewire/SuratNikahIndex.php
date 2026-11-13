<?php

namespace App\Livewire;

use App\Models\SuratNikah;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class SuratNikahIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', SuratNikah::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $suratNikah = SuratNikah::findOrFail($id);
        $this->authorize('delete', $suratNikah);
        $suratNikah->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.surat-nikah-index', [
            'suratNikahs' => SuratNikah::query()
                ->when($this->search !== '', function ($query): void {
                    $query->where(function ($query): void {
                        $query->where('nomor', 'like', '%'.$this->search.'%')
                            ->orWhere('suami', 'like', '%'.$this->search.'%')
                            ->orWhere('istri', 'like', '%'.$this->search.'%');
                    });
                })
                ->latest('id')
                ->paginate(15),
        ])->layout('components.admin-layout', ['title' => 'Surat Nikah']);
    }
}
