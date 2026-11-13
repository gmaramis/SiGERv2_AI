<?php

namespace App\Livewire;

use App\Models\AttendancePb;
use App\Models\AttendanceType;
use App\Models\NewCommers;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class AttendancePbForm extends Component
{
    public ?int $attendancePbId = null;
    public string $attendance_date = '';
    public string $attendance_time = '';
    public ?int $id_anggota = null;
    public ?int $id_attendance_type = null;
    public string $status = 'Present';
    public function mount(?AttendancePb $attendancePb = null): void { if (! $attendancePb?->exists) { $this->authorize('create', AttendancePb::class); return; } $this->authorize('update', $attendancePb); $this->attendancePbId = $attendancePb->id; $this->fill($attendancePb->only(['attendance_date', 'attendance_time', 'id_anggota', 'id_attendance_type', 'status'])); }
    protected function rules(): array { return ['attendance_date' => ['required', 'date'], 'attendance_time' => ['required'], 'id_anggota' => ['required', 'exists:newcommers,id'], 'id_attendance_type' => ['required', 'exists:attendance_types,id'], 'status' => ['required', 'string', 'max:50']]; }
    public function save(): void { $data = $this->validate(); if ($this->attendancePbId) { $record = AttendancePb::findOrFail($this->attendancePbId); $this->authorize('update', $record); $record->update($data); } else { AttendancePb::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/attendance-pb', navigate: true); }
    public function render(): View { return view('livewire.attendance-pb-form', ['newcomers' => NewCommers::orderBy('nama_lengkap')->get(), 'attendanceTypes' => AttendanceType::orderBy('name')->get()])->layout('components.admin-layout', ['title' => $this->attendancePbId ? 'Edit Absensi PB' : 'Absensi PB Baru']); }
}
