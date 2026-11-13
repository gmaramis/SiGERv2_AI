<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\JadwalAj;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use App\Livewire\Concerns\HandlesNullableFields;
use Livewire\Component;

class JadwalAjForm extends Component
{
    use HandlesNullableFields;

    public ?int $jadwalId = null; public string $no_jadwal = ''; public ?int $id_aj = null; public string $tgl_kunjungan = ''; public string $tgl_kunjungan2 = ''; public string $nm_pelayan = '';
    public function mount(?JadwalAj $jadwalAj = null): void { if (! $jadwalAj?->exists) { $this->authorize('create', JadwalAj::class); $this->no_jadwal = 'JADAJ-'.date('YmdHis'); return; } $this->authorize('update', $jadwalAj); abort_if((string) $jadwalAj->status === '1', 403, 'Jadwal sudah terlaksana dan tidak dapat diedit.'); $this->jadwalId = $jadwalAj->id; $this->fill($jadwalAj->only(['no_jadwal', 'id_aj', 'tgl_kunjungan', 'tgl_kunjungan2', 'nm_pelayan'])); }
    protected function rules(): array { return ['no_jadwal' => ['required', 'string', 'max:255'], 'id_aj' => ['required', 'exists:anggota,id'], 'tgl_kunjungan' => ['required', 'date'], 'tgl_kunjungan2' => ['nullable', 'date', 'after_or_equal:tgl_kunjungan'], 'nm_pelayan' => ['required', 'string', 'max:255']]; }
    public function save(): void { $data = $this->validate(); if ($this->jadwalId) { $record = JadwalAj::findOrFail($this->jadwalId); $this->authorize('update', $record); $record->update($data); } else { JadwalAj::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/jadwal-aj', navigate: true); }
    public function render(): View { /** @var \App\Models\User $user */ $user = Auth::user(); $query = Anggota::query(); if ($user->can('view_jadwal::aj') && $user->hasRole(['Leaders', 'Partners', 'Orang Tua Rohani'])) { $query->whereIn('id_time', $user->times->pluck('id')); } return view('livewire.jadwal-aj-form', ['anggotas' => $query->orderBy('nama')->get()])->layout('components.admin-layout', ['title' => $this->jadwalId ? 'Edit Jadwal Jemaat' : 'Jadwal Jemaat Baru']); }
}
