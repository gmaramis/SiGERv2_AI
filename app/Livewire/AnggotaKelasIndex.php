<?php

namespace App\Livewire;

use App\Models\AnggotaKelas;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class AnggotaKelasIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', AnggotaKelas::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id_anggota, int $id_kelas): void
    {
        $record = AnggotaKelas::where('id_anggota', $id_anggota)
            ->where('id_kelas', $id_kelas)
            ->firstOrFail();

        $this->authorize('delete', $record);
        $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.anggota-kelas-index', [
            'records' => AnggotaKelas::with(['anggota', 'kelas'])
                ->when($this->search !== '', function ($query) {
                    $query->whereHas('anggota', fn ($query) => $query->where('nama', 'like', '%'.$this->search.'%'))
                        ->orWhereHas('kelas', fn ($query) => $query->where('nama', 'like', '%'.$this->search.'%'));
                })
                ->orderBy('id_anggota')
                ->orderBy('id_kelas')
                ->paginate(15),
        ])->layout('components.admin-layout', ['title' => 'Anggota Kelas']);
    }
}
