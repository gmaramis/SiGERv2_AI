<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\TimeRequest;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class TimeRequestIndex extends Component
{
    use WithPagination;
    public function mount(): void { $this->authorize('viewAny', TimeRequest::class); }
    public function approve(int $id): void { $record = TimeRequest::findOrFail($id); $item = Anggota::findOrFail($record->id_anggota); $item->update(['is_time' => 'Ya', 'id_time' => $record->id_time]); $record->delete(); }
    public function reject(int $id): void { $record = TimeRequest::findOrFail($id); $this->authorize('delete', $record); $record->delete(); }
    public function render(): View { return view('livewire.time-request-index', ['requests' => TimeRequest::with(['anggota', 'time'])->latest('id')->paginate(15)])->layout('components.admin-layout', ['title' => 'TIME Request']); }
}
