<?php

namespace App\Livewire;

use App\Models\Time;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class TimeForm extends Component
{
    public ?int $timeId = null;
    public string $nama_time = '';
    public function mount(?Time $time = null): void { if (! $time?->exists) { $this->authorize('create', Time::class); return; } $this->authorize('update', $time); $this->timeId = $time->id; $this->nama_time = $time->nama_time; }
    protected function rules(): array { return ['nama_time' => ['required', 'string', 'max:255']]; }
    public function save(): void { $data = $this->validate(); if ($this->timeId) { $record = Time::findOrFail($this->timeId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', Time::class); Time::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/times', navigate: true); }
    public function render(): View { return view('livewire.time-form')->layout('components.admin-layout', ['title' => $this->timeId ? 'Edit TIME' : 'TIME Baru']); }
}
