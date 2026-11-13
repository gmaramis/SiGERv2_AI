<?php

namespace App\Livewire;

use App\Models\Fonnte;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class FonnteIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', Fonnte::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function render(): View { return view('livewire.fonnte-index', ['records' => Fonnte::when($this->search !== '', fn ($query) => $query->where('target', 'like', '%'.$this->search.'%')->orWhere('message', 'like', '%'.$this->search.'%'))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Fonnte']); }
}
