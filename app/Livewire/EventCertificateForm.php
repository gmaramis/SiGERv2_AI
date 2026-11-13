<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\EventCertificate;
use App\Models\EventRegistration;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class EventCertificateForm extends Component
{
    public ?int $certificateId = null; public string $nomor = ''; public ?int $event_id = null; public ?int $event_registration_id = null;
    public function mount(?EventCertificate $eventCertificate = null): void { if (! $eventCertificate?->exists) { $this->authorize('create', EventCertificate::class); $this->nomor = 'E-'.now()->format('ymd').'-'.mt_rand(10000, 99999); return; } $this->authorize('update', $eventCertificate); $this->certificateId = $eventCertificate->id; $this->nomor = $eventCertificate->nomor; $this->event_registration_id = $eventCertificate->event_registration_id; $this->event_id = $eventCertificate->event_registration?->event_id; }
    protected function rules(): array { return ['nomor' => ['required', 'string', 'max:255'], 'event_id' => ['required', 'exists:events,id'], 'event_registration_id' => ['required', 'exists:event_registrations,id', Rule::unique('event_certificates', 'event_registration_id')->ignore($this->certificateId)]]; }
    public function updatedEventId(): void { $this->event_registration_id = null; }
    public function save(): void { $data = $this->validate(); unset($data['event_id']); if ($this->certificateId) { $record = EventCertificate::findOrFail($this->certificateId); $this->authorize('update', $record); $record->update($data); } else { EventCertificate::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/event-certificates', navigate: true); }
    public function render(): View { return view('livewire.event-certificate-form', ['events' => Event::orderBy('event_title')->get(), 'registrations' => $this->event_id ? EventRegistration::where('event_id', $this->event_id)->orderBy('name')->get() : collect()])->layout('components.admin-layout', ['title' => $this->certificateId ? 'Edit Sertifikat' : 'Sertifikat Baru']); }
}
