<?php

namespace App\Livewire;

use App\Models\Kelas;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Component;

class KelasForm extends Component
{
    public ?int $kelasId = null;
    public string $nama = '';
    public string $slug = '';

    public function mount(?Kelas $kelas = null): void
    {
        if (! $kelas?->exists) {
            $this->authorize('create', Kelas::class);
            return;
        }

        $this->authorize('update', $kelas);
        $this->kelasId = $kelas->id;
        $this->nama = $kelas->nama;
        $this->slug = $kelas->slug;
    }

    public function updatedNama(): void
    {
        $this->slug = Str::slug($this->nama);
    }

    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255'],
        ];
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->kelasId) {
            $kelas = Kelas::findOrFail($this->kelasId);
            $this->authorize('update', $kelas);
            $kelas->update($data);
        } else {
            $this->authorize('create', Kelas::class);
            Kelas::create($data);
        }

        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/kelass', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.kelas-form')->layout('components.admin-layout', ['title' => $this->kelasId ? 'Edit Kelas' : 'Kelas Baru']);
    }
}
