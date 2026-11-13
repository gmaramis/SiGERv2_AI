<?php

namespace App\Livewire;

use App\Models\Permission;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class PermissionIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', Permission::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = Permission::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.permission-index', ['permissions' => Permission::when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%')->orWhere('guard_name', 'like', '%'.$this->search.'%'))->latest('id')->paginate(20)])->layout('components.admin-layout', ['title' => 'Permission']); }
}
