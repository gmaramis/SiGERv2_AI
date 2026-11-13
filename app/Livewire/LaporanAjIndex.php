<?php

namespace App\Livewire;

use App\Models\LaporanAj;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class LaporanAjIndex extends Component
{
    use WithPagination; public string $search = '';
    public function mount(): void { $this->authorize('viewAny', LaporanAj::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = LaporanAj::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { /** @var \App\Models\User $user */ $user = Auth::user(); $query = LaporanAj::with(['jadwal', 'anggota']); if ($user->hasRole(['Leaders', 'Partners', 'Orang Tua Rohani'])) { $query->whereHas('anggota', fn ($query) => $query->whereIn('id_time', $user->times->pluck('id'))->orWhere('is_time', 'Belum')); } elseif ($user->hasRole(['Koordinator TIME'])) { $query->whereHas('anggota', fn ($query) => $query->where('is_time', 'Ya')); } elseif ($user->hasRole(['Hospitality'])) { $query->whereHas('anggota', fn ($query) => $query->where('is_time', 'Belum')); } $query->when($this->search !== '', fn ($query) => $query->where('nm_pelayan', 'like', '%'.$this->search.'%')->orWhereHas('anggota', fn ($query) => $query->where('nama', 'like', '%'.$this->search.'%'))); return view('livewire.laporan-aj-index', ['laporans' => $query->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Laporan Kunjungan Jemaat']); }
}
