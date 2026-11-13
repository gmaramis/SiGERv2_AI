<?php

namespace App\Livewire;

use App\Models\JadwalAj;
use App\Models\LaporanAj;
use Illuminate\Contracts\View\View;
use App\Livewire\Concerns\HandlesNullableFields;
use Livewire\Component;

class LaporanAjForm extends Component
{
    use HandlesNullableFields;

    public ?int $laporanId = null; public ?int $id_jadwal = null; public string $tgl_kunjungan = ''; public ?int $id_aj = null; public string $nm_pelayan = ''; public string $laporan = '';
    public function mount(?LaporanAj $laporanAj = null): void { if (! $laporanAj?->exists) { $this->authorize('create', LaporanAj::class); return; } $this->authorize('update', $laporanAj); $this->laporanId = $laporanAj->id; $this->fill($laporanAj->only(['id_jadwal', 'tgl_kunjungan', 'id_aj', 'nm_pelayan', 'laporan'])); }
    protected function rules(): array { return ['id_jadwal' => ['required', 'exists:jadwalaj,id'], 'tgl_kunjungan' => ['required', 'date'], 'id_aj' => ['required', 'exists:anggota,id'], 'nm_pelayan' => ['required', 'string', 'max:255'], 'laporan' => ['nullable', 'string']]; }
    public function save(): void { $data = $this->validate(); if ($this->laporanId) { $record = LaporanAj::findOrFail($this->laporanId); $this->authorize('update', $record); $record->update($data); } else { LaporanAj::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/laporan-ajs', navigate: true); }
    public function render(): View { return view('livewire.laporan-aj-form', ['jadwals' => JadwalAj::with('anggota')->latest('id')->get()])->layout('components.admin-layout', ['title' => $this->laporanId ? 'Edit Laporan Jemaat' : 'Laporan Jemaat Baru']); }
}
