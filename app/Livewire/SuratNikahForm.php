<?php

namespace App\Livewire;

use App\Models\SuratNikah;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class SuratNikahForm extends Component
{
    public ?int $suratNikahId = null;
    public string $nomor = '';
    public string $tgl_pernikahan = '';
    public string $dilayani_oleh = '';
    public string $tgl_surat = '';
    public string $suami = '';
    public string $lahir_suami = '';
    public string $ayah_suami = '';
    public string $ibu_suami = '';
    public string $istri = '';
    public string $lahir_istri = '';
    public string $ayah_istri = '';
    public string $ibu_istri = '';

    public function mount(?SuratNikah $suratNikah = null): void
    {
        if (! $suratNikah?->exists) { $this->nomor = 'N-'.now()->format('ymd').'-'.mt_rand(10000, 99999); $this->authorize('create', SuratNikah::class); return; }
        $this->authorize('update', $suratNikah); $this->suratNikahId = $suratNikah->id; $this->fill($suratNikah->only(['nomor', 'tgl_pernikahan', 'dilayani_oleh', 'tgl_surat', 'suami', 'lahir_suami', 'ayah_suami', 'ibu_suami', 'istri', 'lahir_istri', 'ayah_istri', 'ibu_istri']));
    }
    protected function rules(): array { return ['nomor' => ['required', 'string', 'max:255'], 'tgl_pernikahan' => ['required', 'date'], 'dilayani_oleh' => ['required', 'string', 'max:255'], 'tgl_surat' => ['required', 'date'], 'suami' => ['required', 'string', 'max:255'], 'lahir_suami' => ['required', 'string', 'max:255'], 'ayah_suami' => ['required', 'string', 'max:255'], 'ibu_suami' => ['required', 'string', 'max:255'], 'istri' => ['required', 'string', 'max:255'], 'lahir_istri' => ['required', 'string', 'max:255'], 'ayah_istri' => ['required', 'string', 'max:255'], 'ibu_istri' => ['required', 'string', 'max:255']]; }
    public function save(): void { $data = $this->validate(); if ($this->suratNikahId) { $record = SuratNikah::findOrFail($this->suratNikahId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', SuratNikah::class); SuratNikah::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/surat-nikah', navigate: true); }
    public function render(): View { return view('livewire.surat-nikah-form')->layout('components.admin-layout', ['title' => $this->suratNikahId ? 'Edit Surat Nikah' : 'Surat Nikah Baru']); }
}
