<?php

namespace App\Livewire;

use App\Models\Attendance;
use App\Models\AttendanceType;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AttendanceIndex extends Component
{
    use WithPagination;

    /** Kosong berarti semua tanggal. */
    #[Url(keep: true)]
    public string $tanggal = '';

    #[Url]
    public string $jenis = '';

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', $this->recordModel());

        if (! request()->query->has('tanggal')) {
            $today = now(config('app.church_timezone'))->toDateString();
            $this->tanggal = (string) $this->recordModel()::where('attendance_date', '<=', $today)->max('attendance_date');
        }
        $this->normalizeDate();
    }

    public function updatedTanggal(): void
    {
        $this->normalizeDate();
        // Pilihan jenis mengikuti tanggal, jadi pilihan lama bisa tidak berlaku lagi.
        $this->jenis = '';
        $this->resetPage();
    }

    public function updatedJenis(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function showAllDates(): void
    {
        $this->tanggal = '';
        $this->resetPage();
    }

    public function toggleStatus(int $id): void
    {
        $record = $this->recordModel()::findOrFail($id);
        $this->authorize('update', $record);
        $record->update(['status' => $record->status === 'Present' ? 'Absent' : 'Present']);
        $this->dispatch('notify', message: 'Status berhasil diubah.', type: 'success');
    }

    public function delete(int $id): void
    {
        $record = $this->recordModel()::findOrFail($id);
        $this->authorize('delete', $record);
        $record->delete();
        $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success');
    }

    public function render(): View
    {
        $counts = $this->filtered()->toBase()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return view('livewire.attendance-index', [
            'recordModel' => $this->recordModel(),
            'labels' => $this->labels(),
            'attendances' => $this->filtered()->with(['anggota', 'attendance_type'])->latest('id')->paginate(15),
            'presentTotal' => (int) ($counts['Present'] ?? 0),
            'absentTotal' => (int) ($counts['Absent'] ?? 0),
            'types' => AttendanceType::query()
                ->when($this->tanggal !== '', fn (Builder $query) => $query->whereIn(
                    'id', $this->recordModel()::select('id_attendance_type')->where('attendance_date', $this->tanggal)
                ))
                ->orderBy('name')->pluck('name', 'id'),
            'dateLabel' => $this->tanggal === ''
                ? 'Semua tanggal'
                : Carbon::parse($this->tanggal)->locale('id')->translatedFormat('l, j F Y'),
        ])->layout('components.admin-layout', ['title' => $this->labels()['title']]);
    }

    protected function recordModel(): string
    {
        return Attendance::class;
    }

    protected function labels(): array
    {
        return [
            'title' => 'Absensi Jemaat',
            'subtitle' => 'Kelola laporan kehadiran jemaat.',
            'person' => 'Jemaat',
            'button' => 'Absen Ibadah',
            'route' => 'attendances',
        ];
    }

    protected function filtered(): Builder
    {
        return $this->recordModel()::query()
            ->when($this->tanggal !== '', fn (Builder $query) => $query->where('attendance_date', $this->tanggal))
            ->when($this->jenis !== '', fn (Builder $query) => $query->where('id_attendance_type', (int) $this->jenis))
            ->when(trim($this->search) !== '', fn (Builder $query) => $query->whereHas(
                'anggota', fn (Builder $query) => $query->cariNama($this->search)
            ));
    }

    protected function normalizeDate(): void
    {
        $this->tanggal = substr($this->tanggal, 0, 10);
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $this->tanggal, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $this->tanggal = '';
        }
    }
}
