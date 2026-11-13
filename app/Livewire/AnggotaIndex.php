<?php

namespace App\Livewire;

use App\Models\Anggota;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class AnggotaIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'Jemaat Tetap';

    public function mount(): void
    {
        $this->authorize('viewAny', Anggota::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        abort_unless(in_array($status, ['Jemaat Tetap', 'Simpatisan'], true), 404);

        $this->status = $status;
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $anggota = Anggota::findOrFail($id);
        $this->authorize('delete', $anggota);

        if ($anggota->jadwal_aj()->exists() || $anggota->attendances()->exists()) {
            $this->addError('delete', 'Jemaat sedang digunakan oleh jadwal atau absensi.');
            return;
        }

        $anggota->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success');
    }

    public function render(): View
    {
        $anggotas = Anggota::query()
            ->with(['time', 'kelas'])
            ->where('stat_anggota', $this->status)
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($query): void {
                    $query->where('nama', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('no_telp', 'like', '%'.$this->search.'%');
                });
            })
            ->latest('id')
            ->paginate(15);

        return view('livewire.anggota-index', compact('anggotas'))->layout('components.admin-layout', ['title' => 'Jemaat']);
    }
}