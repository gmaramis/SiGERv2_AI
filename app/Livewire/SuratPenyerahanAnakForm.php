<?php

namespace App\Livewire;

use App\Models\SuratPenyerahanAnak;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class SuratPenyerahanAnakForm extends Component
{
    public ?int $recordId = null; public string $nomor = ''; public string $tgl_surat = ''; public string $tgl_penyerahan = ''; public string $pendeta = ''; public string $nama_anak = ''; public string $tempat_lahir = ''; public string $tgl_lahir = ''; public string $nama_ayah = ''; public string $nama_ibu = '';
    public function mount(?SuratPenyerahanAnak $suratPenyerahanAnak = null): void { if (! $suratPenyerahanAnak?->exists) { $this->authorize('create', SuratPenyerahanAnak::class); $this->nomor = 'P-'.now()->format('ymd').'-'.mt_rand(10000, 99999); return; } $this->authorize('update', $suratPenyerahanAnak); $this->recordId = $suratPenyerahanAnak->id; $this->fill($suratPenyerahanAnak->only(['nomor', 'tgl_surat', 'tgl_penyerahan', 'pendeta', 'nama_anak', 'tempat_lahir', 'tgl_lahir', 'nama_ayah', 'nama_ibu'])); }
    protected function rules(): array { return ['nomor' => ['required', 'string', 'max:255'], 'tgl_surat' => ['required', 'date'], 'tgl_penyerahan' => ['required', 'date'], 'pendeta' => ['required', 'string', 'max:255'], 'nama_anak' => ['required', 'string', 'max:255'], 'tempat_lahir' => ['required', 'string', 'max:255'], 'tgl_lahir' => ['required', 'date'], 'nama_ayah' => ['required', 'string', 'max:255'], 'nama_ibu' => ['required', 'string', 'max:255']]; }
    public function save(): void { $data = $this->validate(); if ($this->recordId) { $record = SuratPenyerahanAnak::findOrFail($this->recordId); $this->authorize('update', $record); $record->update($data); } else { SuratPenyerahanAnak::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/surat-penyerahan-anak', navigate: true); }
    public function render(): View { return view('livewire.surat-penyerahan-anak-form')->layout('components.admin-layout', ['title' => $this->recordId ? 'Edit Surat Penyerahan Anak' : 'Surat Penyerahan Anak Baru']); }
}
