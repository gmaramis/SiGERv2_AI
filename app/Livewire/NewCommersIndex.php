<?php

namespace App\Livewire;

use App\Models\NewCommers;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class NewCommersIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', NewCommers::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void
    {
        $record = NewCommers::findOrFail($id);
        $this->authorize('delete', $record);

        if ($record->converted_anggota_id !== null) {
            $this->addError('delete', 'Data ini sudah dipindahkan ke profil Simpatisan dan dipertahankan sebagai riwayat.');
            return;
        }

        if ($record->jadwal()->exists() || $record->attendances()->exists()) {
            $this->addError('delete', 'Pendatang baru sedang digunakan oleh jadwal atau absensi.');
            return;
        }

        $record->delete();
        $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.new-commers-index', [
            'newcommers' => NewCommers::with('convertedAnggota')
                ->when($this->search !== '', fn ($query) => $query->where(function ($query): void {
                    $query->where('nama_lengkap', 'like', '%'.$this->search.'%')
                        ->orWhere('no_telp', 'like', '%'.$this->search.'%');
                }))
                ->latest('id')
                ->paginate(15),
        ])->layout('components.admin-layout', ['title' => 'Pendatang Baru']);
    }
}
