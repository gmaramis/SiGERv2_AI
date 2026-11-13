<?php

namespace App\Livewire;

use App\Models\Anak;
use App\Models\Pernikahan;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use App\Livewire\Concerns\HandlesNullableFields;
use Livewire\Component;

class AnakForm extends Component
{
    use HandlesNullableFields;

    public ?int $anakId = null;
    public ?int $id_pernikahan = null;
    public string $nama_anak1 = '';
    public string $nama_anak2 = '';
    public string $nama_anak3 = '';
    public string $nama_anak4 = '';
    public string $nama_anak5 = '';
    public string $nama_anak6 = '';

    public function mount(?Anak $anak = null): void
    {
        if (! $anak?->exists) {
            $this->authorize('create', Anak::class);
            return;
        }

        $this->authorize('update', $anak);
        $this->anakId = $anak->id;
        $this->fill($anak->only([
            'id_pernikahan', 'nama_anak1', 'nama_anak2', 'nama_anak3',
            'nama_anak4', 'nama_anak5', 'nama_anak6',
        ]));
    }

    protected function rules(): array
    {
        return [
            'id_pernikahan' => ['required', 'integer', 'exists:pernikahan,id'],
            'nama_anak1' => ['nullable', 'string', 'max:255'],
            'nama_anak2' => ['nullable', 'string', 'max:255'],
            'nama_anak3' => ['nullable', 'string', 'max:255'],
            'nama_anak4' => ['nullable', 'string', 'max:255'],
            'nama_anak5' => ['nullable', 'string', 'max:255'],
            'nama_anak6' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->anakId) {
            $anak = Anak::findOrFail($this->anakId);
            $this->authorize('update', $anak);
            $anak->update($data);
        } else {
            $this->authorize('create', Anak::class);
            Anak::create($data);
        }

        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/anaks', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.anak-form', [
            'pernikahans' => Pernikahan::query()->orderBy('nm_keluarga')->get(),
        ])->layout('components.admin-layout', ['title' => $this->anakId ? 'Edit Anak' : 'Anak Baru']);
    }
}
