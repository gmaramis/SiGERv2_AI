<?php

namespace App\Livewire;

use App\Models\AttendanceType;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Component;

class AttendanceTypeForm extends Component
{
    public ?int $attendanceTypeId = null;
    public string $name = '';
    public string $slug = '';

    public function mount(?AttendanceType $attendanceType = null): void
    {
        if (! $attendanceType?->exists) {
            $this->authorize('create', AttendanceType::class);
            return;
        }
        $this->authorize('update', $attendanceType);
        $this->attendanceTypeId = $attendanceType->id;
        $this->name = $attendanceType->name;
        $this->slug = $attendanceType->slug;
    }

    public function updatedName(): void
    {
        $this->slug = Str::slug($this->name);
    }

    protected function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'slug' => ['required', 'string', 'max:255']];
    }

    public function save(): void
    {
        $data = $this->validate();
        if ($this->attendanceTypeId) {
            $record = AttendanceType::findOrFail($this->attendanceTypeId);
            $this->authorize('update', $record);
            $record->update($data);
        } else {
            $this->authorize('create', AttendanceType::class);
            AttendanceType::create($data);
        }
        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/attendance-types', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.attendance-type-form')->layout('components.admin-layout', ['title' => $this->attendanceTypeId ? 'Edit Jenis Absen' : 'Jenis Absen Baru']);
    }
}
