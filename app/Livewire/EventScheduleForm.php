<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\EventSchedule;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class EventScheduleForm extends Component
{
    public ?int $scheduleId = null;
    public ?int $event_id = null;
    public string $name = '';
    public string $schedule_start = '';
    public string $schedule_end = '';
    public function mount(?EventSchedule $eventSchedule = null): void { if (! $eventSchedule?->exists) { $this->authorize('create', EventSchedule::class); return; } $this->authorize('update', $eventSchedule); $this->scheduleId = $eventSchedule->id; $this->fill($eventSchedule->only(['event_id', 'name', 'schedule_start', 'schedule_end'])); }
    protected function rules(): array { return ['event_id' => ['required', 'exists:events,id'], 'name' => ['required', 'string', 'max:255'], 'schedule_start' => ['nullable'], 'schedule_end' => ['nullable']]; }
    public function save(): void { $data = $this->validate(); if ($this->scheduleId) { $record = EventSchedule::findOrFail($this->scheduleId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', EventSchedule::class); EventSchedule::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/event-schedules', navigate: true); }
    public function render(): View { return view('livewire.event-schedule-form', ['events' => Event::orderBy('event_title')->get()])->layout('components.admin-layout', ['title' => $this->scheduleId ? 'Edit Jadwal Kegiatan' : 'Jadwal Kegiatan Baru']); }
}
