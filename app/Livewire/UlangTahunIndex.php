<?php

namespace App\Livewire;

use App\Models\Anggota;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Daftar jemaat yang berulang tahun, dikelompokkan per bulan.
 */
class UlangTahunIndex extends Component
{
    public const STATUSES = ['Semua', 'Jemaat Tetap', 'Simpatisan'];

    #[Url(as: 'bulan')]
    public int $month = 0;

    #[Url]
    public string $status = 'Semua';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Anggota::class);

        if ($this->month < 1 || $this->month > 12) {
            $this->month = today()->month;
        }
        if (! in_array($this->status, self::STATUSES, true)) {
            $this->status = 'Semua';
        }
    }

    public function setMonth(int $month): void
    {
        abort_unless($month >= 1 && $month <= 12, 404);

        $this->month = $month;
    }

    public function previousMonth(): void
    {
        $this->month = $this->month === 1 ? 12 : $this->month - 1;
    }

    public function nextMonth(): void
    {
        $this->month = $this->month === 12 ? 1 : $this->month + 1;
    }

    public function setStatus(string $status): void
    {
        abort_unless(in_array($status, self::STATUSES, true), 404);

        $this->status = $status;
    }

    public function render(): View
    {
        $year = today()->year;

        $members = $this->baseQuery()
            ->whereMonth('tgl_lahir', $this->month)
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($query): void {
                    $query->where('nama', 'like', '%'.$this->search.'%')
                        ->orWhere('no_telp', 'like', '%'.$this->search.'%');
                });
            })
            ->orderByRaw('DAY(tgl_lahir)')
            ->orderBy('nama')
            ->get(['id', 'nama', 'jk', 'tgl_lahir', 'no_telp', 'stat_anggota', 'st_aktif'])
            ->map(function (Anggota $member) use ($year): Anggota {
                $birthDate = Carbon::parse($member->tgl_lahir);
                // 29 Februari dirayakan 28 Februari pada tahun yang bukan kabisat.
                $day = min($birthDate->day, Carbon::create($year, $this->month, 1)->daysInMonth);
                $birthday = Carbon::create($year, $this->month, $day);
                $age = $year - $birthDate->year;

                $member->setAttribute('birthday', $birthday);
                $member->setAttribute('turning_age', $age > 0 && $age < 120 ? $age : null);
                $member->setAttribute('whatsapp', $this->whatsappNumber($member->no_telp));

                return $member;
            });

        $monthCounts = $this->monthCounts();

        return view('livewire.ulang-tahun-index', [
            'members' => $members,
            'monthCounts' => $monthCounts,
            'maxMonthCount' => max(1, $monthCounts->max()),
            'summary' => [
                'total' => $members->count(),
                'today' => $members->filter(fn (Anggota $m): bool => $m->birthday->isToday())->count(),
                'upcoming' => $members->filter(fn (Anggota $m): bool => $m->birthday->isAfter(today()))->count(),
            ],
            'statusOptions' => self::STATUSES,
            'monthNames' => $this->monthNames(),
            'year' => $year,
        ])->layout('components.admin-layout', ['title' => 'Ulang Tahun Jemaat']);
    }

    private function baseQuery()
    {
        return Anggota::query()
            ->whereNotNull('tgl_lahir')
            ->when($this->status !== 'Semua', fn ($query) => $query->where('stat_anggota', $this->status));
    }

    /**
     * @return Collection<int, int> jumlah per bulan (1–12)
     */
    private function monthCounts(): Collection
    {
        $counts = $this->baseQuery()
            ->select(DB::raw('MONTH(tgl_lahir) as bulan'), DB::raw('COUNT(*) as total'))
            ->groupBy('bulan')
            ->pluck('total', 'bulan');

        return collect(range(1, 12))->mapWithKeys(fn (int $m): array => [$m => (int) ($counts[$m] ?? 0)]);
    }

    /**
     * Nomor WhatsApp berformat internasional (62…), atau null bila nomor tidak valid.
     */
    private function whatsappNumber(?string $phone): ?string
    {
        if ($phone === null || preg_match('/[a-z]/i', $phone)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : null;
    }

    /**
     * @return array<int, string>
     */
    private function monthNames(): array
    {
        return collect(range(1, 12))
            ->mapWithKeys(fn (int $m): array => [$m => Carbon::create(2000, $m, 1)->locale('id')->translatedFormat('F')])
            ->all();
    }
}
