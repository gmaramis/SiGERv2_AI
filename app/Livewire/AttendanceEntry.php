<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\AttendanceType;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Mencatat kehadiran banyak jemaat berturut-turut untuk satu ibadah.
 * AttendancePbEntry memakai layar yang sama untuk pendatang baru.
 */
class AttendanceEntry extends Component
{
    use WithPagination;

    protected const RESULT_LIMIT = 8;

    #[Url(as: 'tanggal')]
    public string $attendance_date = '';

    #[Url(as: 'jenis')]
    public $id_attendance_type = null;

    public string $attendance_time = '';

    public bool $manualTime = false;

    public string $typeSearch = '';

    public string $search = '';

    public string $notice = '';

    public bool $noticeIsError = false;

    public function mount(): void
    {
        $this->authorize('create', $this->recordModel());

        // Nilai dari alamat URL bisa apa saja, jadi pastikan jenisnya memang ada.
        $this->id_attendance_type = is_numeric($this->id_attendance_type)
            ? AttendanceType::find((int) $this->id_attendance_type)?->id
            : null;
        if (! $this->validDate()) {
            $this->attendance_date = $this->churchNow()->toDateString();
        }
    }

    public function updatedAttendanceDate(): void
    {
        $this->manualTime = false;
        $this->attendance_time = '';
        $this->clearNotice();
        $this->resetPage('hadir');
    }

    public function updatedAttendanceTime(): void
    {
        $this->clearNotice();
    }

    public function updatedSearch(): void
    {
        $this->clearNotice();
    }

    public function useManualTime(): void
    {
        $this->manualTime = true;
        $this->attendance_time = $this->churchNow()->format('H:i');
    }

    public function chooseType(int $id): void
    {
        $this->id_attendance_type = AttendanceType::findOrFail($id)->id;
        $this->typeSearch = '';
        $this->clearNotice();
        $this->resetPage('hadir');
        $this->dispatch('fokus-cari');
    }

    public function clearType(): void
    {
        $this->id_attendance_type = null;
        $this->typeSearch = '';
        $this->clearNotice();
        $this->resetPage('hadir');
    }

    public function record(int $anggotaId): void
    {
        $this->authorize('create', $this->recordModel());

        if (! $this->id_attendance_type || ! AttendanceType::whereKey($this->id_attendance_type)->exists()) {
            $this->fail('Pilih jenis ibadah dulu.');

            return;
        }
        if (! $this->validDate()) {
            $this->fail('Pilih tanggal ibadah dulu.');

            return;
        }
        if (! $this->isAutoTime() && ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $this->attendance_time)) {
            $this->fail('Isi waktu dulu di bagian atas.');

            return;
        }

        $time = $this->isAutoTime() ? $this->churchNow()->format('H:i:s') : $this->attendance_time.':00';

        // Baris jemaat dikunci supaya klik ganda atau dua petugas tidak membuat absen ganda.
        [$member, $created] = DB::transaction(function () use ($anggotaId, $time): array {
            $member = $this->personModel()::whereKey($anggotaId)->lockForUpdate()->firstOrFail();
            $record = [
                'id_anggota' => $member->id,
                'id_attendance_type' => $this->id_attendance_type,
                'attendance_date' => $this->attendance_date,
            ];
            if ($this->blockedReason($member) !== null || $this->recordModel()::where($record)->exists()) {
                return [$member, false];
            }
            $this->recordModel()::create($record + ['attendance_time' => $time, 'status' => 'Present']);

            return [$member, true];
        });

        if (! $created) {
            $this->fail($this->personName($member).' '.($this->blockedReason($member) ?? 'sudah tercatat di ibadah ini').'.');

            return;
        }

        $this->search = '';
        $this->notice = $this->personName($member).' tercatat hadir.';
        $this->noticeIsError = false;
        $this->resetPage('hadir');
        $this->dispatch('fokus-cari');
    }

    public function undo(int $attendanceId): void
    {
        $record = $this->recordModel()::with('anggota')->findOrFail($attendanceId);
        $this->authorize('delete', $record);
        $record->delete();

        $this->notice = ($this->personName($record->anggota) ?? 'Absensi').' dibatalkan.';
        $this->noticeIsError = false;
    }

    public function render(): View
    {
        $results = $this->results();
        $total = $this->id_attendance_type && $this->validDate() ? $this->presentQuery()->count() : 0;
        $lastPage = max(1, (int) ceil($total / 8));
        if ($this->getPage('hadir') > $lastPage) {
            $this->setPage($lastPage, 'hadir');
        }

        return view('livewire.attendance-entry', [
            'labels' => $this->labels(),
            'autoTime' => $this->isAutoTime(),
            'isToday' => $this->isToday(),
            'dateLabel' => $this->validDate()
                ? CarbonImmutable::parse($this->attendance_date)->locale('id')->translatedFormat('l, j F Y')
                : 'Pilih tanggal',
            'selectedType' => $this->id_attendance_type ? AttendanceType::find($this->id_attendance_type) : null,
            'types' => $this->id_attendance_type ? collect() : $this->types(),
            'results' => $results,
            'resultTotal' => $results->isEmpty() ? 0 : $this->memberQuery()->count(),
            'searchReady' => $this->searchReady(),
            'present' => $total ? $this->presentQuery()->with('anggota')->latest('id')->paginate(8, pageName: 'hadir') : null,
            'presentTotal' => $total,
        ])->layout('components.admin-layout', ['title' => $this->labels()['title']]);
    }

    /** @return class-string<Model> */
    protected function recordModel(): string
    {
        return Attendance::class;
    }

    /** @return class-string<Model> */
    protected function personModel(): string
    {
        return Anggota::class;
    }

    protected function personRelations(): array
    {
        return ['time'];
    }

    protected function labels(): array
    {
        return [
            'title' => 'Absen Ibadah',
            'subtitle' => 'Pilih ibadahnya sekali, lalu catat jemaat satu per satu.',
            'indexRoute' => 'attendances.index',
        ];
    }

    protected function personInfo(Model $person): string
    {
        return collect([$person->time?->nama_time, $person->stat_anggota])->filter()->implode(' · ');
    }

    /** Alasan orang ini tidak boleh dicatat di layar ini, atau null bila boleh. */
    protected function blockedReason(Model $person): ?string
    {
        return null;
    }

    protected function nameColumn(): string
    {
        return (new ($this->personModel()))->kolomNama();
    }

    protected function personName(?Model $person): ?string
    {
        return $person?->{$this->nameColumn()};
    }

    protected function results(): Collection
    {
        if (! $this->searchReady()) {
            return collect();
        }

        $members = $this->memberQuery()->with($this->personRelations())->orderBy($this->nameColumn())->limit(self::RESULT_LIMIT)->get();
        $statuses = $this->id_attendance_type && $this->validDate()
            ? $this->recordModel()::where('id_attendance_type', $this->id_attendance_type)
                ->where('attendance_date', $this->attendance_date)
                ->whereIn('id_anggota', $members->modelKeys())
                ->pluck('status', 'id_anggota')
            : collect();
        $topId = $members->first(fn (Model $member) => ! $statuses->has($member->id) && $this->blockedReason($member) === null)?->id;

        return $members->map(fn (Model $member) => [
            'id' => $member->id,
            'name' => $this->personName($member),
            'info' => $this->personInfo($member),
            'recorded' => $statuses->has($member->id),
            'present' => $statuses->get($member->id) === 'Present',
            'blocked' => $this->blockedReason($member) !== null,
            'top' => $member->id === $topId,
        ]);
    }

    protected function memberQuery(): Builder
    {
        return $this->personModel()::query()->cariNama($this->search);
    }

    protected function searchReady(): bool
    {
        return mb_strlen(trim(str_replace(['%', '_', '\\'], ' ', $this->search))) >= 2;
    }

    protected function presentQuery(): Builder
    {
        return $this->recordModel()::query()
            ->where('id_attendance_type', $this->id_attendance_type)
            ->where('attendance_date', $this->attendance_date)
            ->where('status', 'Present');
    }

    /** Tanpa kata kunci: jenis yang paling baru dipakai, dilengkapi jenis terbaru. */
    protected function types(): Collection
    {
        $search = trim($this->typeSearch);
        if ($search !== '') {
            return AttendanceType::where('name', 'like', '%'.$search.'%')->latest('id')->limit(8)->get();
        }

        $recentIds = $this->recordModel()::query()
            ->where('attendance_date', '>=', $this->churchNow()->subDays(60)->toDateString())
            ->groupBy('id_attendance_type')
            ->orderByRaw('MAX(id) DESC')
            ->limit(5)
            ->pluck('id_attendance_type');
        $recent = AttendanceType::findMany($recentIds)->sortBy(fn ($type) => $recentIds->search($type->id))->values();

        return $recent->concat(
            AttendanceType::whereNotIn('id', $recentIds)->latest('id')->limit(5 - $recent->count())->get()
        );
    }

    protected function isAutoTime(): bool
    {
        return $this->isToday() && ! $this->manualTime;
    }

    protected function isToday(): bool
    {
        return $this->attendance_date === $this->churchNow()->toDateString();
    }

    protected function validDate(): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $this->attendance_date, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    protected function churchNow(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.church_timezone'));
    }

    protected function fail(string $message): void
    {
        $this->notice = $message;
        $this->noticeIsError = true;
    }

    protected function clearNotice(): void
    {
        $this->notice = '';
        $this->noticeIsError = false;
    }
}
