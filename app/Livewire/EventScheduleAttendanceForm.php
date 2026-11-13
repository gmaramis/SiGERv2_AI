<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventSchedule;
use App\Models\EventScheduleAttendance;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class EventScheduleAttendanceForm extends Component
{
    public ?int $recordId = null; public string $attendance_date = ''; public string $attendance_time = ''; public ?int $event_id = null; public ?int $event_schedule_id = null; public ?int $event_registration_id = null;
    public function mount(?EventScheduleAttendance $eventScheduleAttendance = null): void { $this->attendance_date = now()->toDateString(); $this->attendance_time = now()->format('H:i'); if ($eventScheduleAttendance?->exists) { $this->authorize('update', $eventScheduleAttendance); $this->recordId = $eventScheduleAttendance->id; $this->fill($eventScheduleAttendance->only(['attendance_date', 'attendance_time', 'event_schedule_id', 'event_registration_id'])); $this->event_id = $eventScheduleAttendance->event_schedule?->event_id; } else { $this->authorize('create', EventScheduleAttendance::class); } }
    public function updatedEventId(): void { $this->event_schedule_id = null; $this->event_registration_id = null; }
    protected function rules(): array { return ['attendance_date' => ['nullable', 'date'], 'attendance_time' => ['nullable'], 'event_id' => ['required', 'exists:events,id'], 'event_schedule_id' => ['required', 'exists:event_schedules,id'], 'event_registration_id' => ['required', 'exists:event_registrations,id']]; }
    public function save(): void { $data = $this->validate(); unset($data['event_id']); if ($this->recordId) { $record = EventScheduleAttendance::findOrFail($this->recordId); $this->authorize('update', $record); $record->update($data); } else { EventScheduleAttendance::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/event-schedule-attendances', navigate: true); }
    public function render(): View { return view('livewire.event-schedule-attendance-form', ['events' => Event::orderBy('event_title')->get(), 'schedules' => $this->event_id ? EventSchedule::where('event_id', $this->event_id)->orderBy('name')->get() : collect(), 'registrations' => $this->event_id ? EventRegistration::where('event_id', $this->event_id)->orderBy('name')->get() : collect()])->layout('components.admin-layout', ['title' => $this->recordId ? 'Edit Absen Kegiatan' : 'Absen Kegiatan Baru']); }
}
