<?php

namespace App\Livewire;

use App\Models\JadwalAj;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class JadwalAjIndex extends Component
{
    use WithPagination; public string $search = '';
    public function mount(): void { $this->authorize('viewAny', JadwalAj::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = JadwalAj::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { /** @var \App\Models\User $user */ $user = Auth::user(); $query = JadwalAj::with('anggota')->when($this->search !== '', fn ($query) => $query->where('no_jadwal', 'like', '%'.$this->search.'%')->orWhere('nm_pelayan', 'like', '%'.$this->search.'%')->orWhereHas('anggota', fn ($query) => $query->where('nama', 'like', '%'.$this->search.'%'))); if ($user->can('view_jadwal::aj') && $user->hasRole(['Leaders', 'Partners', 'Orang Tua Rohani'])) { $query->whereHas('anggota', fn ($query) => $query->whereIn('id_time', $user->times->pluck('id'))); } return view('livewire.jadwal-aj-index', ['jadwals' => $query->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Jadwal Kunjungan Jemaat']); }
}
