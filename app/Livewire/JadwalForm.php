<?php

namespace App\Livewire;

use App\Models\Jadwal;
use App\Models\NewCommers;
use Illuminate\Contracts\View\View;
use App\Livewire\Concerns\HandlesNullableFields;
use Livewire\Component;

class JadwalForm extends Component
{
    use HandlesNullableFields;

    public ?int $jadwalId = null; public string $no_jadwal = ''; public ?int $id_pb = null; public string $tgl_kunjungan = ''; public string $tgl_kunjungan2 = ''; public string $nm_pelayan = '';
    public function mount(?Jadwal $jadwal = null): void { if (! $jadwal?->exists) { $this->authorize('create', Jadwal::class); $this->no_jadwal = 'JADPB-'.date('YmdHis'); return; } $this->authorize('update', $jadwal); abort_if((string) $jadwal->status !== '0', 403, 'Jadwal sudah tidak dapat diedit.'); $this->jadwalId = $jadwal->id; $this->fill($jadwal->only(['no_jadwal', 'id_pb', 'tgl_kunjungan', 'tgl_kunjungan2', 'nm_pelayan'])); }
    protected function rules(): array { return ['no_jadwal' => ['required', 'string', 'max:255'], 'id_pb' => ['required', 'exists:newcommers,id'], 'tgl_kunjungan' => ['required', 'date'], 'tgl_kunjungan2' => ['nullable', 'date', 'after_or_equal:tgl_kunjungan'], 'nm_pelayan' => ['required', 'string', 'max:255']]; }
    public function save(): void { $data = $this->validate(); if ($this->jadwalId) { $record = Jadwal::findOrFail($this->jadwalId); $this->authorize('update', $record); $record->update($data); } else { Jadwal::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/jadwals', navigate: true); }
    public function render(): View { return view('livewire.jadwal-form', ['newcommers' => NewCommers::where('is_layani', 1)->orderBy('nama_lengkap')->get()])->layout('components.admin-layout', ['title' => $this->jadwalId ? 'Edit Jadwal PB' : 'Jadwal PB Baru']); }
}
