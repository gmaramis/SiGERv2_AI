<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\Time;
use App\Models\TimeRequest;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class TimeRequestForm extends Component
{
    public ?int $id_anggota = null;
    public ?int $id_time = null;
    public function mount(): void { $this->authorize('create', TimeRequest::class); }
    protected function rules(): array { return ['id_anggota' => ['required', 'exists:anggota,id'], 'id_time' => ['required', 'exists:time,id']]; }
    public function save(): void { TimeRequest::create($this->validate()); session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/time-requests', navigate: true); }
    public function render(): View { return view('livewire.time-request-form', ['anggotas' => Anggota::orderBy('nama')->get(), 'times' => Time::orderBy('nama_time')->get()])->layout('components.admin-layout', ['title' => 'TIME Request Baru']); }
}
