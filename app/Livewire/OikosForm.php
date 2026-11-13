<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\Oikos;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use App\Livewire\Concerns\HandlesNullableFields;
use Livewire\Component;

class OikosForm extends Component
{
    use HandlesNullableFields;

    public ?int $oikosId = null;
    public ?int $id_anggota = null;
    public string $nama = '';
    public string $pergumulan = 'a';
    public string $dll = '';
    public function mount(?Oikos $oikos = null): void { if (! $oikos?->exists) { $this->authorize('create', Oikos::class); return; } $this->authorize('update', $oikos); $this->oikosId = $oikos->id; $this->fill($oikos->only(['id_anggota', 'nama', 'pergumulan', 'dll'])); }
    public function updatedIdAnggota(): void { $this->nama = $this->id_anggota ? (Anggota::find($this->id_anggota)?->nama ?? '') : ''; }
    protected function rules(): array { return ['id_anggota' => ['nullable', 'exists:anggota,id'], 'nama' => ['required', 'string', 'max:255'], 'pergumulan' => ['required', 'in:a,b,c,d,e'], 'dll' => ['nullable', 'string', 'max:255']]; }
    public function save(): void { $data = $this->validate(); if ($this->oikosId) { $record = Oikos::findOrFail($this->oikosId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', Oikos::class); Oikos::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/oikos', navigate: true); }
    public function render(): View { /** @var \App\Models\User $user */ $user = Auth::user(); $query = Anggota::query(); if ($user->can('view_oikos') && $user->hasRole(['Leaders', 'Partners', 'Orang Tua Rohani'])) { $query->whereIn('id_time', $user->times->pluck('id')); } return view('livewire.oikos-form', ['anggotas' => $query->orderBy('nama')->get()])->layout('components.admin-layout', ['title' => $this->oikosId ? 'Edit OIKOS' : 'OIKOS Baru']); }
}
