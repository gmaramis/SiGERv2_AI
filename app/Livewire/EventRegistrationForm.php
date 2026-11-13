<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\Bidang;
use App\Models\Event;
use App\Models\EventRegistration;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use App\Livewire\Concerns\HandlesNullableFields;
use Livewire\Component;
use Livewire\WithFileUploads;

class EventRegistrationForm extends Component
{
    use HandlesNullableFields;

    use WithFileUploads;
    public ?int $registrationId = null;
    public ?int $event_id = null;
    public ?int $id_anggota = null;
    public string $name = '';
    public string $email = '';
    public string $telpon = '';
    public ?int $id_bidang = null;
    public string $bidang = '';
    public $photo;

    public function mount(?EventRegistration $registration = null): void
    {
        if (! $registration?->exists) { $this->authorize('create', EventRegistration::class); return; }
        $this->authorize('update', $registration); $this->registrationId = $registration->id; $this->fill($registration->only(['event_id', 'id_anggota', 'name', 'email', 'telpon', 'id_bidang', 'bidang']));
    }
    public function updatedIdAnggota(): void { $item = $this->id_anggota ? Anggota::find($this->id_anggota) : null; $this->name = $item?->nama ?? ''; $this->email = $item?->email ?? ''; $this->telpon = $item?->no_telp ?? ''; }
    public function updatedIdBidang(): void { $this->bidang = $this->id_bidang ? (Bidang::find($this->id_bidang)?->nama ?? '') : ''; }
    protected function rules(): array { return ['event_id' => ['required', 'exists:events,id'], 'id_anggota' => ['nullable', 'exists:anggota,id'], 'name' => ['nullable', 'string', 'max:255'], 'email' => ['nullable', 'email', 'max:255'], 'telpon' => ['nullable', 'string', 'max:255'], 'id_bidang' => ['nullable', 'exists:bidangs,id'], 'bidang' => ['nullable', 'string', 'max:255'], 'photo' => ['nullable', 'image', 'max:1024']]; }
    public function save(): void
    {
        $data = $this->validate(); if ($this->photo) { $data['photo'] = $this->photo->store('assets/event_registrations', 'public'); } else { unset($data['photo']); }
        if ($this->registrationId) { $record = EventRegistration::findOrFail($this->registrationId); $this->authorize('update', $record); if (! $record->qrcode || ! File::exists(public_path('storage/assets/qrcode/'.$record->qrcode.'.png'))) { $data['qrcode'] = $this->createQr(); } $record->update($data); } else { $this->authorize('create', EventRegistration::class); $data['qrcode'] = $this->createQr(); EventRegistration::create($data); }
        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/event-registrations', navigate: true);
    }
    private function createQr(): string { $qrcode = 'cV26gx4FYd67wymVwyGbLXmMI5KUwjjObu9ZxRstONEeDOXDhpcqMnayZ4y27NFYJmnBFeB67oEpSFhebmXtFW5ZBqEj4xA4W53F-'.Str::random(100); $result = (new PngWriter())->write(QrCode::create($qrcode)->setEncoding(new Encoding('UTF-8'))->setErrorCorrectionLevel(ErrorCorrectionLevel::Low)->setSize(300)->setMargin(10)->setRoundBlockSizeMode(RoundBlockSizeMode::Margin)->setForegroundColor(new Color(0, 0, 0))->setBackgroundColor(new Color(255, 255, 255))); File::ensureDirectoryExists(public_path('storage/assets/qrcode')); $result->saveToFile(public_path('storage/assets/qrcode/'.$qrcode.'.png')); return $qrcode; }
    public function render(): View { return view('livewire.event-registration-form', ['events' => Event::orderBy('event_title')->get(), 'anggotas' => Anggota::orderBy('nama')->get(), 'bidangs' => Bidang::orderBy('nama')->get()])->layout('components.admin-layout', ['title' => $this->registrationId ? 'Edit Registrasi' : 'Registrasi Kegiatan Baru']); }
}
