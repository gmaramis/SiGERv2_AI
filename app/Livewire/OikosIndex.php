<?php

namespace App\Livewire;

use App\Models\Oikos;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class OikosIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', Oikos::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = Oikos::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user(); $timeIds = $user->times->pluck('id');
        $query = Oikos::with('anggota')->when($this->search !== '', fn ($query) => $query->where('nama', 'like', '%'.$this->search.'%')->orWhere('dll', 'like', '%'.$this->search.'%'));
        if ($user->can('view_oikos') && $user->hasRole(['Leaders', 'Partners', 'Orang Tua Rohani'])) { $query->whereHas('anggota', fn ($query) => $query->whereIn('id_time', $timeIds)); }
        return view('livewire.oikos-index', ['oikoses' => $query->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'OIKOS']);
    }
}
