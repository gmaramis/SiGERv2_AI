<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\Baptisan;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class BaptisanForm extends Component
{
    public ?int $baptisanId = null;
    public string $no_suratb = '';
    public string $tgl_surat = '';
    public ?int $id_anggota = null;
    public string $nama = '';
    public string $tempat_lahir = '';
    public string $tgl_lahir = '';
    public string $tgl_baptis = '';
    public function mount(?Baptisan $baptisan = null): void { if (! $baptisan?->exists) { $this->no_suratb = 'B-'.now()->format('ymd').'-'.mt_rand(10000, 99999); $this->authorize('create', Baptisan::class); return; } $this->authorize('update', $baptisan); $this->baptisanId = $baptisan->id; $this->fill($baptisan->only(['no_suratb', 'tgl_surat', 'id_anggota', 'nama', 'tempat_lahir', 'tgl_lahir', 'tgl_baptis'])); }
    public function updatedIdAnggota(): void { $anggota = $this->id_anggota ? Anggota::find($this->id_anggota) : null; $this->nama = $anggota?->nama ?? ''; $this->tempat_lahir = $anggota?->tempat_lahir ?? ''; $this->tgl_lahir = $anggota?->tgl_lahir ?? ''; }
    protected function rules(): array { return ['no_suratb' => ['required', 'string', 'max:255'], 'tgl_surat' => ['required', 'date'], 'id_anggota' => ['required', 'exists:anggota,id'], 'nama' => ['required', 'string', 'max:255'], 'tempat_lahir' => ['required', 'string', 'max:255'], 'tgl_lahir' => ['required', 'date'], 'tgl_baptis' => ['required', 'date']]; }
    public function save(): void { $data = $this->validate(); if ($this->baptisanId) { $record = Baptisan::findOrFail($this->baptisanId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', Baptisan::class); Baptisan::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/baptisans', navigate: true); }
    public function render(): View { return view('livewire.baptisan-form', ['anggotas' => Anggota::orderBy('nama')->get()])->layout('components.admin-layout', ['title' => $this->baptisanId ? 'Edit Surat Baptisan' : 'Surat Baptisan Baru']); }
}
