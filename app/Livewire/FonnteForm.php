<?php

namespace App\Livewire;

use App\Models\Fonnte;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class FonnteForm extends Component
{
    public ?int $fonnteId = null;
    public string $device = '';
    public string $target = '';
    public string $message = '';
    public string $stateid = '';
    public string $status = '';
    public string $state = '';
    public function mount(?Fonnte $fonnte = null): void { if (! $fonnte?->exists) { $this->authorize('create', Fonnte::class); return; } $this->authorize('update', $fonnte); $this->fonnteId = $fonnte->id; $this->fill($fonnte->only(['device', 'target', 'message', 'stateid', 'status', 'state'])); }
    protected function rules(): array { return ['device' => ['nullable', 'string', 'max:255'], 'target' => ['required', 'string', 'max:255'], 'message' => ['required', 'string'], 'stateid' => ['nullable', 'string', 'max:255'], 'status' => ['required', 'string', 'max:255'], 'state' => ['nullable', 'string', 'max:255']]; }
    public function save(): void { $data = $this->validate(); if ($this->fonnteId) { $record = Fonnte::findOrFail($this->fonnteId); $this->authorize('update', $record); $record->update($data); } else { Fonnte::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/fonntes', navigate: true); }
    public function render(): View { return view('livewire.fonnte-form')->layout('components.admin-layout', ['title' => $this->fonnteId ? 'Edit Fonnte' : 'Pesan Fonnte Baru']); }
}
