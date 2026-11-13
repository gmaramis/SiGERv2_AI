<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class AnggotaKelasForm extends Component
{
    public ?string $recordId = null;
    public ?int $id_anggota = null;
    public ?int $id_kelas = null;

    public function mount(?int $id_anggota = null, ?int $id_kelas = null): void
    {
        if ($id_anggota !== null && $id_kelas !== null) {
            $anggotaKelas = AnggotaKelas::where('id_anggota', $id_anggota)
                ->where('id_kelas', $id_kelas)
                ->first();

            if (! $anggotaKelas) {
                abort(404);
            }

            $this->authorize('update', $anggotaKelas);
            $this->recordId = $anggotaKelas->id_anggota.'-'.$anggotaKelas->id_kelas;
            $this->id_anggota = $anggotaKelas->id_anggota;
            $this->id_kelas = $anggotaKelas->id_kelas;

            return;
        }

        $this->authorize('create', AnggotaKelas::class);
    }

    protected function rules(): array
    {
        return [
            'id_anggota' => ['required', 'exists:anggota,id'],
            'id_kelas' => ['required', 'exists:kelas,id'],
        ];
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->recordId !== null) {
            $record = AnggotaKelas::where('id_anggota', $this->id_anggota)
                ->where('id_kelas', $this->id_kelas)
                ->firstOrFail();

            $this->authorize('update', $record);
            $record->update($data);
        } else {
            AnggotaKelas::create($data);
        }

        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/anggota-kelas', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.anggota-kelas-form', [
            'anggotas' => Anggota::orderBy('nama')->get(),
            'kelass' => Kelas::orderBy('nama')->get(),
        ])->layout('components.admin-layout', ['title' => 'Anggota Kelas']);
    }
}
