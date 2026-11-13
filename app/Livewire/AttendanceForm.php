<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\AttendanceType;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class AttendanceForm extends Component
{
    public ?int $attendanceId = null;
    public string $attendance_date = '';
    public string $attendance_time = '';
    public ?int $id_anggota = null;
    public ?int $id_attendance_type = null;
    public string $status = 'Present';
    public function mount(?Attendance $attendance = null): void
    {
        if (! $attendance?->exists) { $this->authorize('create', Attendance::class); return; }
        $this->authorize('update', $attendance); $this->attendanceId = $attendance->id; $this->fill($attendance->only(['attendance_date', 'attendance_time', 'id_anggota', 'id_attendance_type', 'status']));
    }
    protected function rules(): array { return ['attendance_date' => ['required', 'date'], 'attendance_time' => ['required'], 'id_anggota' => ['required', 'exists:anggota,id'], 'id_attendance_type' => ['required', 'exists:attendance_types,id'], 'status' => ['required', 'string', 'max:50']]; }
    public function save(): void
    {
        $data = $this->validate();
        if ($this->attendanceId) { $record = Attendance::findOrFail($this->attendanceId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', Attendance::class); Attendance::create($data); }
        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/attendances', navigate: true);
    }
    public function render(): View { return view('livewire.attendance-form', ['anggotas' => Anggota::orderBy('nama')->get(), 'attendanceTypes' => AttendanceType::orderBy('name')->get()])->layout('components.admin-layout', ['title' => $this->attendanceId ? 'Edit Absensi Jemaat' : 'Absensi Jemaat Baru']); }
}
