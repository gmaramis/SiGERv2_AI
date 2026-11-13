<?php

namespace App\Livewire;

use App\Models\Bidang;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class BidangForm extends Component
{
    public ?int $bidangId = null;
    public string $nama = '';

    public function mount(?Bidang $bidang = null): void
    {
        if (! $bidang?->exists) {
            $this->authorize('create', Bidang::class);
            return;
        }

        $this->authorize('update', $bidang);
        $this->bidangId = $bidang->id;
        $this->nama = $bidang->nama;
    }

    protected function rules(): array
    {
        return ['nama' => ['required', 'string', 'max:255']];
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->bidangId) {
            $bidang = Bidang::findOrFail($this->bidangId);
            $this->authorize('update', $bidang);
            $bidang->update($data);
        } else {
            $this->authorize('create', Bidang::class);
            Bidang::create($data);
        }

        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/bidangs', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.bidang-form')->layout('components.admin-layout', ['title' => $this->bidangId ? 'Edit Bidang' : 'Bidang Baru']);
    }
}
