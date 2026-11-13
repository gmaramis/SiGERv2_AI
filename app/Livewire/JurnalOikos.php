<?php

namespace App\Livewire;

use App\Models\JurnalOikos as JurnalOikosModel;
use App\Models\Oikos;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class JurnalOikos extends Component
{
    public Oikos $oikos;
    public ?int $jurnalId = null;
    public string $tgl_jurnal = '';
    public bool $a = true;
    public bool $b = true;
    public string $c = '';
    public string $d = '';
    public string $e = '';
    public string $f = 'a';
    public bool $kegiatan = true;
    public string $penghalang = '';

    public function mount(Oikos $oikos, ?JurnalOikosModel $jurnalOikos = null): void
    {
        $this->authorize('view', $oikos);
        $this->oikos = $oikos;
        if ($jurnalOikos?->exists) {
            abort_unless((int) $jurnalOikos->id_oikos === (int) $oikos->id, 404);
            $this->jurnalId = $jurnalOikos->id;
            $this->fill($jurnalOikos->only(['tgl_jurnal', 'a', 'b', 'c', 'd', 'e', 'f', 'kegiatan', 'penghalang']));
        }
    }

    protected function rules(): array
    {
        return ['tgl_jurnal' => ['required', 'date'], 'a' => ['boolean'], 'b' => ['boolean'], 'c' => ['nullable', 'string', 'max:255'], 'd' => ['nullable', 'string', 'max:255'], 'e' => ['nullable', 'string', 'max:255'], 'f' => ['required', 'in:a,b,c,d,e'], 'kegiatan' => ['boolean'], 'penghalang' => ['nullable', 'string', 'max:255']];
    }

    public function save(): void
    {
        $data = $this->validate();
        $data['id_oikos'] = $this->oikos->id;
        if ($data['kegiatan']) { $data['penghalang'] = null; }
        if ($this->jurnalId) { $record = JurnalOikosModel::findOrFail($this->jurnalId); $record->update($data); } else { JurnalOikosModel::create($data); }
        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/oikos/'.$this->oikos->id.'/jurnal', navigate: true);
    }

    public function delete(int $id): void
    {
        $record = JurnalOikosModel::where('id_oikos', $this->oikos->id)->findOrFail($id);
        $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.jurnal-oikos', ['journals' => JurnalOikosModel::where('id_oikos', $this->oikos->id)->latest('id')->get()])->layout('components.admin-layout', ['title' => 'Jurnal OIKOS']);
    }
}
