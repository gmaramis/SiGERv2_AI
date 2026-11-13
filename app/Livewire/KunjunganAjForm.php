<?php

namespace App\Livewire;

use App\Models\KunjunganAj;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class KunjunganAjForm extends Component
{
    public ?int $kunjunganId = null;
    public string $tgl_kunjungan = '';
    public ?int $id_aj = null;
    public string $nm_pelayan = '';
    public string $laporan = '';
    public function mount(?KunjunganAj $kunjunganAj = null): void { if (! $kunjunganAj?->exists) { $this->authorize('create', KunjunganAj::class); return; } $this->authorize('update', $kunjunganAj); $this->kunjunganId = $kunjunganAj->id; $this->fill($kunjunganAj->only(['tgl_kunjungan', 'id_aj', 'nm_pelayan', 'laporan'])); }
    protected function rules(): array { return ['tgl_kunjungan' => ['required', 'date'], 'id_aj' => ['required', 'integer'], 'nm_pelayan' => ['required', 'string', 'max:255'], 'laporan' => ['required', 'string', 'max:255']]; }
    public function save(): void { $data = $this->validate(); if ($this->kunjunganId) { $record = KunjunganAj::findOrFail($this->kunjunganId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', KunjunganAj::class); KunjunganAj::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/kunjungan-aj', navigate: true); }
    public function render(): View { return view('livewire.kunjungan-aj-form')->layout('components.admin-layout', ['title' => $this->kunjunganId ? 'Edit Kunjungan Jemaat' : 'Kunjungan Jemaat Baru']); }
}
