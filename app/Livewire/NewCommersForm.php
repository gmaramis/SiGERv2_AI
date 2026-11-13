<?php

namespace App\Livewire;

use App\Models\NewCommers;
use App\Models\Time;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class NewCommersForm extends Component
{
    public ?int $newcommersId = null;
    public string $tgl_datang = '';
    public string $nama_lengkap = '';
    public string $tgl_lahir = '';
    public string $alamat = '';
    public string $no_telp = '';
    public string $pekerjaan = '';
    public bool $is_layani = false;
    public ?string $jk = null;
    public ?string $tempat_lahir = null;
    public ?string $email = null;
    public ?string $status_nikah = null;
    public ?string $pend_akhir = null;
    public string $is_time = 'Belum';
    public ?int $id_time = null;

    public function mount(?NewCommers $newcommers = null): void
    {
        if (! $newcommers?->exists) {
            $this->authorize('create', NewCommers::class);
            return;
        }

        $this->authorize('update', $newcommers);
        abort_if($newcommers->converted_anggota_id !== null, 404);
        $this->newcommersId = $newcommers->id;
        $this->fill($newcommers->only([
            'tgl_datang', 'nama_lengkap', 'tgl_lahir', 'alamat', 'no_telp', 'pekerjaan',
            'is_layani', 'jk', 'tempat_lahir', 'email', 'status_nikah', 'pend_akhir',
            'is_time', 'id_time',
        ]));
        $this->is_time = $newcommers->is_time ?: 'Belum';
    }

    protected function rules(): array
    {
        return [
            'tgl_datang' => ['required', 'date'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'tgl_lahir' => ['required', 'date'],
            'alamat' => ['required', 'string', 'max:255'],
            'no_telp' => ['required', 'string', 'max:255'],
            'pekerjaan' => ['required', 'string', 'max:255'],
            'is_layani' => ['boolean'],
            'jk' => ['nullable', Rule::in(['Pria', 'Wanita'])],
            'tempat_lahir' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'status_nikah' => ['nullable', Rule::in(['Single', 'Menikah', 'Duda/Janda'])],
            'pend_akhir' => ['nullable', Rule::in([
                'Belum / Tidak Bersekolah', 'TK', 'SD', 'SMP', 'SMA/SMK',
                'D1', 'D2', 'D3', 'D4', 'S-1', 'S-2', 'S-3',
            ])],
            'is_time' => ['required', Rule::in(['Ya', 'Belum'])],
            'id_time' => ['nullable', 'exists:time,id'],
        ];
    }

    public function save(): void
    {
        $data = $this->validate();
        $data['id_time'] = $data['is_time'] === 'Ya' ? $data['id_time'] : null;

        if ($this->newcommersId) {
            $record = NewCommers::findOrFail($this->newcommersId);
            $this->authorize('update', $record);
            abort_if($record->converted_anggota_id !== null, 404);
            $record->update($data);
        } else {
            NewCommers::create($data);
        }

        session()->flash('success', 'Data berhasil disimpan.');
        $this->redirect('/admin/new-commers', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.new-commers-form', [
            'times' => Time::query()->orderBy('nama_time')->get(),
        ])->layout('components.admin-layout', ['title' => $this->newcommersId ? 'Edit Pendatang Baru' : 'Pendatang Baru']);
    }
}
