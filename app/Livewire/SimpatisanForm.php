<?php

namespace App\Livewire;

use App\Models\Simpatisan;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use App\Livewire\Concerns\HandlesNullableFields;
use Livewire\Component;

class SimpatisanForm extends Component
{
    use HandlesNullableFields;

    public ?int $simpatisanId = null; public string $no_ktp = ''; public string $nama = ''; public string $tempat_lahir = ''; public string $tgl_lahir = ''; public string $jk = 'Pria'; public string $alamat = ''; public string $no_telp = ''; public string $email = ''; public string $pekerjaan = ''; public string $status_nikah = 'Single'; public string $pend_akhir = 'SD'; public string $is_time = 'Belum'; public ?int $id_time = null; public bool $st_aktif = true;
    public function mount(?Simpatisan $simpatisan = null): void { if (! $simpatisan?->exists) { $this->authorize('create', Simpatisan::class); return; } $this->authorize('update', $simpatisan); $this->simpatisanId = $simpatisan->id; $this->fill($simpatisan->only(['no_ktp', 'nama', 'tempat_lahir', 'tgl_lahir', 'jk', 'alamat', 'no_telp', 'email', 'pekerjaan', 'status_nikah', 'pend_akhir', 'is_time', 'id_time', 'st_aktif'])); }
    protected function rules(): array { return ['no_ktp' => ['nullable', 'string', 'max:255'], 'nama' => ['required', 'string', 'max:100'], 'tempat_lahir' => ['required', 'string', 'max:50'], 'tgl_lahir' => ['required', 'date'], 'jk' => ['required', Rule::in(['Pria', 'Wanita'])], 'alamat' => ['required', 'string', 'max:100'], 'no_telp' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:100'], 'pekerjaan' => ['required', 'string', 'max:100'], 'status_nikah' => ['required', 'string', 'max:50'], 'pend_akhir' => ['nullable', 'string', 'max:20'], 'is_time' => ['required', Rule::in(['Ya', 'Belum'])], 'id_time' => ['nullable', 'exists:time,id'], 'st_aktif' => ['boolean']]; }
    public function save(): void { $data = $this->validate(); $data['stat_anggota'] = 'Simpatisan'; $data['id_time'] = $this->is_time === 'Ya' ? $data['id_time'] : null; if ($this->simpatisanId) { $record = Simpatisan::where('stat_anggota', 'Simpatisan')->findOrFail($this->simpatisanId); $this->authorize('update', $record); $record->update($data); } else { Simpatisan::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/simpatisans', navigate: true); }
    public function render(): View { return view('livewire.simpatisan-form')->layout('components.admin-layout', ['title' => $this->simpatisanId ? 'Edit Simpatisan' : 'Simpatisan Baru']); }
}
