<?php

namespace App\Livewire;

use App\Models\EventRegistration;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class EventRegistrationIndex extends Component
{
    use WithPagination;
    public string $search = '';
    public function mount(): void { $this->authorize('viewAny', EventRegistration::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = EventRegistration::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.event-registration-index', ['registrations' => EventRegistration::with('event')->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%')->orWhere('email', 'like', '%'.$this->search.'%'))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Registrasi Kegiatan']); }
}
