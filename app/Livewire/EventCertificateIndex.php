<?php

namespace App\Livewire;

use App\Models\EventCertificate;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class EventCertificateIndex extends Component
{
    use WithPagination; public string $search = '';
    public function mount(): void { $this->authorize('viewAny', EventCertificate::class); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function delete(int $id): void { $record = EventCertificate::findOrFail($id); $this->authorize('delete', $record); $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success'); }
    public function render(): View { return view('livewire.event-certificate-index', ['certificates' => EventCertificate::with('event_registration.event')->when($this->search !== '', fn ($query) => $query->where('nomor', 'like', '%'.$this->search.'%')->orWhereHas('event_registration', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%')))->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'Sertifikat Kegiatan']); }
}
