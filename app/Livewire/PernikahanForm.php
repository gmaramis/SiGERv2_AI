<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\Pernikahan;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PernikahanForm extends Component
{
    public ?int $pernikahanId = null;
    public string $no_kk = '';
    public string $tgl_nikah = '';
    public string $nm_keluarga = '';
    public ?int $id_anggota = null;
    public string $nm_pasangan = '';
    public function mount(?Pernikahan $pernikahan = null): void { if (! $pernikahan?->exists) { $this->authorize('create', Pernikahan::class); return; } $this->authorize('update', $pernikahan); $this->pernikahanId = $pernikahan->id; $this->fill($pernikahan->only(['no_kk', 'tgl_nikah', 'nm_keluarga', 'id_anggota', 'nm_pasangan'])); }
    protected function rules(): array { return ['no_kk' => ['required', 'string', 'max:255'], 'tgl_nikah' => ['required', 'date'], 'nm_keluarga' => ['required', 'string', 'max:255'], 'id_anggota' => ['required', 'exists:anggota,id'], 'nm_pasangan' => ['required', 'string', 'max:255']]; }
    public function save(): void { $data = $this->validate(); if ($this->pernikahanId) { $record = Pernikahan::findOrFail($this->pernikahanId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', Pernikahan::class); Pernikahan::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/pernikahans', navigate: true); }
    public function render(): View { return view('livewire.pernikahan-form', ['anggotas' => Anggota::where('jk', 'Pria')->orderBy('nama')->get()])->layout('components.admin-layout', ['title' => $this->pernikahanId ? 'Edit Pernikahan' : 'Pernikahan Baru']); }
}
