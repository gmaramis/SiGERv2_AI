<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\Kelas;
use App\Models\Time;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use App\Livewire\Concerns\HandlesNullableFields;
use Livewire\Component;

class AnggotaForm extends Component
{
    use HandlesNullableFields;

    public ?int $anggotaId = null;
    public string $no_ktp = '';
    public string $nama = '';
    public string $tempat_lahir = '';
    public string $tgl_lahir = '';
    public string $jk = 'Pria';
    public string $alamat = '';
    public string $no_telp = '';
    public string $email = '';
    public string $pekerjaan = '';
    public string $status_nikah = 'Single';
    public string $pend_akhir = 'SD';
    public string $is_time = 'Belum';
    public ?int $id_time = null;
    public string $stat_anggota = 'Jemaat Tetap';
    public bool $st_aktif = true;
    public array $kelas = [];

    public function mount(?Anggota $anggota = null): void
    {
        if (! $anggota?->exists) {
            $this->authorize('create', Anggota::class);
            return;
        }

        $this->authorize('update', $anggota);
        $this->anggotaId = $anggota->id;
        $this->fill($anggota->only([
            'no_ktp', 'nama', 'tempat_lahir', 'tgl_lahir', 'jk', 'alamat', 'no_telp',
            'email', 'pekerjaan', 'status_nikah', 'pend_akhir', 'is_time', 'id_time',
            'stat_anggota', 'st_aktif',
        ]));
        $this->kelas = $anggota->kelas()->pluck('kelas.id')->all();
    }

    protected function rules(): array
    {
        return [
            'no_ktp' => ['nullable', 'string', 'max:255'],
            'nama' => ['required', 'string', 'max:100'],
            'tempat_lahir' => ['required', 'string', 'max:50'],
            'tgl_lahir' => ['required', 'date'],
            'jk' => ['required', Rule::in(['Pria', 'Wanita'])],
            'alamat' => ['required', 'string', 'max:100'],
            'no_telp' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:100'],
            'pekerjaan' => ['required', 'string', 'max:100'],
            'status_nikah' => ['required', Rule::in(['Single', 'Menikah', 'Duda/Janda'])],
            'pend_akhir' => ['nullable', 'string', 'max:20'],
            'is_time' => ['required', Rule::in(['Ya', 'Belum'])],
            'id_time' => ['nullable', 'exists:time,id'],
            'stat_anggota' => ['required', Rule::in(['Jemaat Tetap', 'Simpatisan'])],
            'st_aktif' => ['boolean'],
            'kelas' => ['array'],
            'kelas.*' => ['integer', 'exists:kelas,id'],
        ];
    }

    public function save(): void
    {
        $data = $this->validate();
        $kelas = $data['kelas'];
        unset($data['kelas']);
        $data['id_time'] = $this->is_time === 'Ya' ? $data['id_time'] : null;

        if ($this->anggotaId) {
            $anggota = Anggota::findOrFail($this->anggotaId);
            $this->authorize('update', $anggota);
            $anggota->update($data);
        } else {
            $this->authorize('create', Anggota::class);
            $anggota = Anggota::create($data);
        }

        $anggota->kelas()->sync($kelas);
        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/anggotas', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.anggota-form', [
            'times' => Time::query()->orderBy('nama_time')->get(),
            'kelasOptions' => Kelas::query()->orderBy('nama')->get(),
        ])->layout('components.admin-layout', ['title' => $this->anggotaId ? 'Edit Jemaat' : 'Jemaat Baru']);
    }
}
