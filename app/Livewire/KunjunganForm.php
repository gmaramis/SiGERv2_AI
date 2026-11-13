<?php

namespace App\Livewire;

use App\Models\Kunjungan;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class KunjunganForm extends Component
{
    public ?int $kunjunganId = null;
    public string $tgl_kunjungan = '';
    public ?int $id_pb = null;
    public string $nm_pelayan = '';
    public string $laporan = '';
    public function mount(?Kunjungan $kunjungan = null): void { if (! $kunjungan?->exists) { $this->authorize('create', Kunjungan::class); return; } $this->authorize('update', $kunjungan); $this->kunjunganId = $kunjungan->id; $this->fill($kunjungan->only(['tgl_kunjungan', 'id_pb', 'nm_pelayan', 'laporan'])); }
    protected function rules(): array { return ['tgl_kunjungan' => ['required', 'date'], 'id_pb' => ['required', 'integer'], 'nm_pelayan' => ['required', 'string', 'max:255'], 'laporan' => ['required', 'string', 'max:255']]; }
    public function save(): void { $data = $this->validate(); if ($this->kunjunganId) { $record = Kunjungan::findOrFail($this->kunjunganId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', Kunjungan::class); Kunjungan::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/kunjungans', navigate: true); }
    public function render(): View { return view('livewire.kunjungan-form')->layout('components.admin-layout', ['title' => $this->kunjunganId ? 'Edit Kunjungan' : 'Kunjungan Baru']); }
}
