<?php

namespace App\Livewire;

use App\Models\Event;
use Illuminate\Contracts\View\View;
use App\Livewire\Concerns\HandlesNullableFields;
use Livewire\Component;
use Livewire\WithFileUploads;

class EventForm extends Component
{
    use HandlesNullableFields;

    use WithFileUploads;
    public ?int $eventId = null;
    public string $event_title = '';
    public string $event_date = '';
    public string $event_time = '';
    public string $event_location = '';
    public string $event_description = '';
    public string $event_start = '';
    public string $event_end = '';
    public string $card_qrcode_size = '';
    public string $card_photo_size = '';
    public string $card_font_size = '';
    public string $card_font_color = '';
    public string $category = 'primary';
    public $photo;
    public $card_template;
    public $certificate_template;

    public function mount(?Event $event = null): void
    {
        if (! $event?->exists) { $this->authorize('create', Event::class); return; }
        $this->authorize('update', $event); $this->eventId = $event->id; $this->fill($event->only(['event_title', 'event_date', 'event_time', 'event_location', 'event_description', 'event_start', 'event_end', 'card_qrcode_size', 'card_photo_size', 'card_font_size', 'card_font_color', 'category']));
    }
    protected function rules(): array { return ['event_title' => ['nullable', 'string', 'max:255'], 'event_date' => ['nullable', 'date'], 'event_time' => ['nullable'], 'event_location' => ['nullable', 'string', 'max:255'], 'event_description' => ['nullable', 'string'], 'event_start' => ['nullable', 'date'], 'event_end' => ['nullable', 'date'], 'card_qrcode_size' => ['nullable', 'string', 'max:255'], 'card_photo_size' => ['nullable', 'string', 'max:255'], 'card_font_size' => ['nullable', 'string', 'max:255'], 'card_font_color' => ['nullable', 'string', 'max:255'], 'category' => ['required', 'in:primary,info,success,danger'], 'photo' => ['nullable', 'file', 'max:5120'], 'card_template' => ['nullable', 'file', 'max:5120'], 'certificate_template' => ['nullable', 'file', 'max:5120']]; }
    public function save(): void
    {
        $data = $this->validate(); foreach (['photo', 'card_template', 'certificate_template'] as $file) { if ($this->{$file}) { $data[$file] = $this->{$file}->store('assets/events', 'public'); } else { unset($data[$file]); } }
        if ($this->eventId) { $record = Event::findOrFail($this->eventId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', Event::class); Event::create($data); }
        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/events', navigate: true);
    }
    public function render(): View { return view('livewire.event-form')->layout('components.admin-layout', ['title' => $this->eventId ? 'Edit Kegiatan' : 'Kegiatan Baru']); }
}
