<?php

namespace App\Livewire;

use App\Models\Jadwal;
use App\Models\Laporan;
use Illuminate\Contracts\View\View;
use App\Livewire\Concerns\HandlesNullableFields;
use Livewire\Component;

class LaporanForm extends Component
{
    use HandlesNullableFields;

    public ?int $laporanId = null; public ?int $id_jadwal = null; public string $tgl_kunjungan = ''; public ?int $id_pb = null; public string $nm_pelayan = ''; public string $laporan = '';
    public function mount(?Laporan $laporan = null): void { if (! $laporan?->exists) { $this->authorize('create', Laporan::class); return; } $this->authorize('update', $laporan); $this->laporanId = $laporan->id; $this->fill($laporan->only(['id_jadwal', 'tgl_kunjungan', 'id_pb', 'nm_pelayan', 'laporan'])); }
    protected function rules(): array { return ['id_jadwal' => ['required', 'exists:jadwal,id'], 'tgl_kunjungan' => ['required', 'date'], 'id_pb' => ['required', 'exists:newcommers,id'], 'nm_pelayan' => ['required', 'string', 'max:255'], 'laporan' => ['nullable', 'string']]; }
    public function save(): void { $data = $this->validate(); if ($this->laporanId) { $record = Laporan::findOrFail($this->laporanId); $this->authorize('update', $record); $record->update($data); } else { Laporan::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/laporans', navigate: true); }
    public function render(): View { return view('livewire.laporan-form', ['jadwals' => Jadwal::with('pendatang_baru')->latest('id')->get()])->layout('components.admin-layout', ['title' => $this->laporanId ? 'Edit Laporan PB' : 'Laporan PB Baru']); }
}
