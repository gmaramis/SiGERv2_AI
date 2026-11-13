<?php

namespace App\Livewire;

use App\Models\AttendanceType;
use App\Models\AttendanceUser;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class AttendanceUserForm extends Component
{
    public ?int $attendanceUserId = null;
    public string $attendance_date = '';
    public string $attendance_time = '';
    public ?int $id_user = null;
    public ?int $id_attendance_type = null;
    public string $status = 'Present';
    public function mount(?AttendanceUser $attendanceUser = null): void
    {
        if (! $attendanceUser?->exists) { $this->authorize('create', AttendanceUser::class); return; }
        $this->authorize('update', $attendanceUser); $this->attendanceUserId = $attendanceUser->id; $this->fill($attendanceUser->only(['attendance_date', 'attendance_time', 'id_user', 'id_attendance_type', 'status']));
    }
    protected function rules(): array { return ['attendance_date' => ['required', 'date'], 'attendance_time' => ['required'], 'id_user' => ['required', 'exists:users,id'], 'id_attendance_type' => ['required', 'exists:attendance_types,id'], 'status' => ['required', 'string', 'max:50']]; }
    public function save(): void
    {
        $data = $this->validate();
        if ($this->attendanceUserId) { $record = AttendanceUser::findOrFail($this->attendanceUserId); $this->authorize('update', $record); $record->update($data); } else { $this->authorize('create', AttendanceUser::class); AttendanceUser::create($data); }
        session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/attendance-users', navigate: true);
    }
    public function render(): View { return view('livewire.attendance-user-form', ['users' => User::orderBy('name')->get(), 'attendanceTypes' => AttendanceType::orderBy('name')->get()])->layout('components.admin-layout', ['title' => $this->attendanceUserId ? 'Edit Absensi Staff' : 'Absensi Staff Baru']); }
}
