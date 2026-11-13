<?php

namespace App\Livewire;

use App\Models\Attendance;
use App\Models\AttendanceSummary;
use App\Models\AttendanceType;
use App\Models\Time;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Database\Eloquent\Builder;

class LaporanKehadiranIbadah extends Component
{
    use WithPagination;

    public $startDate;
    public $endDate;
    public $id_attendance_type;
    public $created_from;
    public $created_until;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasRole('super_admin') || $user->can('view_any_attendance')), 403);

        $this->startDate = now()->startOfWeek();
        $this->endDate = now()->endOfWeek();
        $this->id_attendance_type = 47;
    }

    /**
     * Rekap per tanggal dan jenis absen, dihitung langsung dari tabel
     * attendances (setara dengan view attendance_summary) agar tidak
     * bergantung pada DEFINER view di server basis data.
     */
    public function getRowsProperty()
    {
        return Attendance::query()
            ->join('attendance_types', 'attendance_types.id', '=', 'attendances.id_attendance_type')
            ->selectRaw('attendances.attendance_date, attendances.id_attendance_type, attendance_types.name AS attendance_type_name')
            ->selectRaw("SUM(CASE WHEN attendances.status = 'Present' THEN 1 ELSE 0 END) AS present_total")
            ->selectRaw("SUM(CASE WHEN attendances.status = 'Absent' THEN 1 ELSE 0 END) AS absent_total")
            ->selectRaw('COUNT(*) AS total')
            ->when($this->id_attendance_type, function (Builder $query): void {
                $query->where('attendances.id_attendance_type', $this->id_attendance_type);
            })
            ->when($this->created_from, function (Builder $query): void {
                $query->whereDate('attendances.attendance_date', '>=', $this->created_from);
            })
            ->when($this->created_until, function (Builder $query): void {
                $query->whereDate('attendances.attendance_date', '<=', $this->created_until);
            })
            ->groupBy('attendances.attendance_date', 'attendances.id_attendance_type', 'attendance_types.name')
            ->orderByDesc('attendances.attendance_date')
            ->paginate(10);
    }

    public function updatedIdAttendanceType(): void
    {
        $this->resetPage();
    }

    public function updatedCreatedFrom(): void
    {
        $this->resetPage();
    }

    public function updatedCreatedUntil(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.laporan-kehadiran-ibadah', [
            'rows' => $this->rows,
            'attendanceTypes' => AttendanceType::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
