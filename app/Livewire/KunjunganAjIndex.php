<?php

namespace App\Livewire;

use App\Models\KunjunganAj;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class KunjunganAjIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', KunjunganAj::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = KunjunganAj::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user(); $timeIds = $user->times->pluck('id');
        $query = KunjunganAj::query()->when($this->search !== '', fn ($query) => $query->where('nm_pelayan', 'like', '%'.$this->search.'%')->orWhere('laporan', 'like', '%'.$this->search.'%')->orWhere('id_aj', 'like', '%'.$this->search.'%'));
        if ($user->hasRole(['Leaders']) && $user->hasRole(['Hospitality'])) { $query->where('st_aktif', 1)->whereIn('id_time', $timeIds)->orWhere('is_time', 'Belum'); } elseif ($user->hasRole('Leaders') || $user->hasRole('Partners')) { $query->where('st_aktif', 1)->whereIn('id_time', $timeIds); } elseif ($user->hasRole(['Koordinator TIME'])) { $query->where('st_aktif', 1)->where('is_time', 'Ya'); } elseif ($user->hasRole(['Hospitality'])) { $query->where('st_aktif', 1)->where('is_time', 'Belum'); }
        return view('livewire.kunjungan-aj-index', ['kunjungans' => $query->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Kunjungan Jemaat']);
    }
}
