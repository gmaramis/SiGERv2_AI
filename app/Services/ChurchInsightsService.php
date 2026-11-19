<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Kelas;
use App\Models\NewCommers;
use App\Models\User;
use App\Services\Assistant\ProfileAggregates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyiapkan ringkasan data gereja untuk Asisten Gereja.
 *
 * Semua data disaring berdasarkan permission pengguna. Untuk pengguna selain
 * super admin yang terhubung ke TIME, data jemaat/absensi/pendatang baru
 * dibatasi ke TIME tersebut. Model bahasa tidak pernah mendapat akses SQL.
 */
class ChurchInsightsService
{
    /**
     * @return array<string, mixed>
     */
    public function forUser(User $user, ?string $question = null): array
    {
        $access = $this->accessFor($user);
        $canSeeMembers = $access['member_data'];
        $canSeeAttendance = $access['attendance_data'];
        $canSeeClasses = $access['class_data'];
        $canSeeVisits = $access['visit_recommendations'];
        $canSeeUsers = $access['user_data'];
        $assignedTimeIds = $this->assignedTimeIds($user, $access);
        $today = today();

        $context = [
            'today' => $today->copy()->locale('id')->translatedFormat('l, d F Y'),
            'access' => [
                'is_super_admin' => $access['is_super_admin'],
                'member_data' => $canSeeMembers,
                'attendance_data' => $canSeeAttendance,
                'class_data' => $canSeeClasses,
                'visit_recommendations' => $canSeeVisits,
                'user_data' => $canSeeUsers,
                'newcomer_data' => $access['newcomer_data'],
                'event_data' => $access['event_data'],
            ],
            'scope' => $assignedTimeIds->isNotEmpty() ? 'TIME yang terhubung dengan akun' : 'seluruh data',
            'accessible_pages' => $access['accessible_pages'],
            'definitions' => [
                'attendance_counts' => 'Jumlah catatan absensi berstatus hadir (Present), bukan jumlah orang unik. Jendela N hari mencakup hari ini dan N-1 hari sebelumnya.',
            ],
            'rules' => [
                'pendatang_to_simpatisan' => 'Minimal '.MemberProgressionRules::NEWCOMER_PRESENT_SESSIONS.' tanggal kehadiran berbeda dalam '.MemberProgressionRules::NEWCOMER_WINDOW_DAYS.' hari terakhir dan profil lengkap (jenis kelamin, tempat lahir, email, status pernikahan, pendidikan terakhir).',
                'simpatisan_to_jemaat_tetap' => 'Aktif, sudah menjadi simpatisan minimal '.MemberProgressionRules::SIMPATISAN_MINIMUM_AGE_DAYS.' hari, dan minimal '.MemberProgressionRules::SIMPATISAN_PRESENT_SESSIONS.' tanggal kehadiran berbeda dalam '.MemberProgressionRules::SIMPATISAN_WINDOW_DAYS.' hari terakhir.',
                'visit_recommendation' => 'Minimal '.MemberProgressionRules::INACTIVE_ABSENCE_SESSIONS.' catatan tidak hadir (Absent) dalam '.MemberProgressionRules::INACTIVE_WINDOW_DAYS.' hari terakhir.',
                'schedule' => 'Aturan kenaikan status diperiksa otomatis setiap hari pukul 02.00. Status tidak pernah diturunkan otomatis.',
            ],
        ];

        if ($canSeeMembers) {
            $context['members'] = [
                'total' => $this->memberQuery($assignedTimeIds)->count(),
                'active' => $this->memberQuery($assignedTimeIds)->where('st_aktif', true)->count(),
                'by_status' => $this->memberQuery($assignedTimeIds)
                    ->selectRaw('stat_anggota, COUNT(*) AS total')
                    ->groupBy('stat_anggota')
                    ->pluck('total', 'stat_anggota')
                    ->map(fn ($total) => (int) $total)
                    ->all(),
                // Jumlah aktif per status, dari query yang sama (aktif dan status bukan sinonim).
                'active_by_status' => $this->memberQuery($assignedTimeIds)
                    ->where('st_aktif', true)
                    ->selectRaw('stat_anggota, COUNT(*) AS total')
                    ->groupBy('stat_anggota')
                    ->pluck('total', 'stat_anggota')
                    ->map(fn ($total) => (int) $total)
                    ->all(),
                // Distribusi satu atribut (tanpa tabulasi silang); kelompok < 5 orang disamarkan.
                'profile' => $this->profileAggregates($assignedTimeIds, $today),
            ];
            $context['birthdays_next_7_days'] = $this->birthdaysBetween($user, $today, $today->copy()->addDays(6), 10);
        }

        if ($canSeeAttendance) {
            $context['attendance'] = [
                'present_7_days' => $this->presentCount($assignedTimeIds, $today->copy()->subDays(6), $today),
                'present_30_days' => $this->presentCount($assignedTimeIds, $today->copy()->subDays(29), $today),
                'present_90_days' => $this->presentCount($assignedTimeIds, $today->copy()->subDays(89), $today),
                'present_180_days' => $this->presentCount($assignedTimeIds, $today->copy()->subDays(179), $today),
                'unique_attendees_30_days' => $this->attendanceQuery($assignedTimeIds)
                    ->where('status', 'Present')
                    ->whereBetween('attendance_date', [$today->copy()->subDays(29)->toDateString(), $today->toDateString()])
                    ->distinct()
                    ->count('id_anggota'),
                'this_week' => $this->presentCount($assignedTimeIds, $today->copy()->startOfWeek(), $today),
                'last_week' => $this->presentCount($assignedTimeIds, $today->copy()->startOfWeek()->subWeek(), $today->copy()->startOfWeek()->subDay()),
            ];
        }

        if ($canSeeMembers && $canSeeAttendance && $canSeeClasses) {
            $memberIds = $this->memberQuery($assignedTimeIds)->select('id');
            $classes = Kelas::query()
                ->orderBy('nama')
                ->get()
                ->map(fn (Kelas $class): array => [
                    'name' => $class->nama,
                    'members' => $class->anggota()->whereIn('anggota.id', $memberIds)->count(),
                    'present_30_days' => $this->attendanceQuery($assignedTimeIds)
                        ->where('status', 'Present')
                        ->whereBetween('attendance_date', [$today->copy()->subDays(29)->toDateString(), $today->toDateString()])
                        ->whereIn('id_anggota', $class->anggota()->whereIn('anggota.id', $this->memberQuery($assignedTimeIds)->select('id'))->select('anggota.id'))
                        ->distinct()
                        ->count('id_anggota'),
                ])
                ->all();
            $highestAttendance = max(array_column($classes, 'present_30_days') ?: [0]);

            $context['classes'] = collect($classes)
                ->map(fn (array $class): array => [
                    ...$class,
                    'attendance_activity' => $class['present_30_days'] > 0 ? 'Ada anggota hadir' : 'Belum ada anggota hadir',
                    'most_active' => $highestAttendance > 0 && $class['present_30_days'] === $highestAttendance,
                ])
                ->all();
        }

        if ($canSeeMembers && $canSeeAttendance) {
            $context['growth_by_month'] = collect(range(5, 0))
                ->map(function (int $monthsAgo) use ($assignedTimeIds): array {
                    $month = today()->startOfMonth()->subMonths($monthsAgo);
                    $start = $month->toDateString();
                    $end = $month->copy()->endOfMonth()->toDateString();

                    return [
                        'month' => $month->locale('id')->translatedFormat('M Y'),
                        'new_members' => $this->memberQuery($assignedTimeIds)
                            ->whereBetween('created_at', [$start.' 00:00:00', $end.' 23:59:59'])
                            ->count(),
                        'unique_attendees' => $this->attendanceQuery($assignedTimeIds)
                            ->where('status', 'Present')
                            ->whereBetween('attendance_date', [$start, $end])
                            ->distinct()
                            ->count('id_anggota'),
                    ];
                })
                ->all();
        }

        if ($access['newcomer_data']) {
            $monthStart = $today->copy()->startOfMonth();
            $lastMonthStart = $monthStart->copy()->subMonthNoOverflow();
            $context['newcomers'] = [
                'this_month' => $this->newcomerQuery($assignedTimeIds)->whereBetween('tgl_datang', [$monthStart->toDateString(), $today->toDateString()])->count(),
                'last_month' => $this->newcomerQuery($assignedTimeIds)->whereBetween('tgl_datang', [$lastMonthStart->toDateString(), $monthStart->copy()->subDay()->toDateString()])->count(),
                'total' => $this->newcomerQuery($assignedTimeIds)->count(),
                'converted_to_simpatisan' => $this->newcomerQuery($assignedTimeIds)->whereNotNull('converted_anggota_id')->count(),
            ];
        }

        if ($access['event_data']) {
            $context['upcoming_events'] = $this->eventsBetween($today, $today->copy()->addDays(30), 8);
        }

        if ($canSeeVisits) {
            $context['visit_recommendations'] = $this->visitRecommendations($assignedTimeIds);
        }

        if ($question !== null && ($personName = $this->personLookupName($question)) !== null) {
            $context['person_lookup'] = [
                'search' => $personName,
                'member_data_available' => $canSeeMembers,
                'user_data_available' => $canSeeUsers,
                'members' => [],
                'users' => [],
            ];

            if ($canSeeMembers) {
                $context['person_lookup']['members'] = $this->memberQuery($assignedTimeIds)
                    ->select(['id', 'nama', 'stat_anggota', 'st_aktif', 'id_time'])
                    ->with('time:id,nama_time')
                    ->where('nama', 'like', '%'.$this->escapeLike($personName).'%')
                    ->orderBy('nama')
                    ->limit(10)
                    ->get()
                    ->map(fn (Anggota $member): array => [
                        'name' => $member->nama,
                        'status' => $member->stat_anggota,
                        'active' => (bool) $member->st_aktif,
                        'time' => $member->time?->nama_time,
                    ])
                    ->all();
            }

            if ($canSeeUsers) {
                $context['person_lookup']['users'] = User::query()
                    ->select(['id', 'name', 'email'])
                    ->with('roles:id,name')
                    ->where('name', 'like', '%'.$this->escapeLike($personName).'%')
                    ->orderBy('name')
                    ->limit(10)
                    ->get()
                    ->map(fn (User $matchedUser): array => [
                        'name' => $matchedUser->name,
                        'email' => $matchedUser->email,
                        'roles' => $matchedUser->roles->pluck('name')->all(),
                    ])
                    ->all();
            }
        }

        return $context;
    }

    /**
     * Ringkasan absensi untuk periode tertentu sesuai cakupan pengguna.
     *
     * @return array{present_records: int, unique_attendees: int, service_dates: int, absent_records: int}
     */
    public function attendanceSummary(User $user, Carbon $start, Carbon $end): array
    {
        $timeIds = $this->assignedTimeIds($user, $this->accessFor($user));
        $range = [$start->toDateString(), $end->toDateString()];
        $present = fn (): Builder => $this->attendanceQuery($timeIds)->where('status', 'Present')->whereBetween('attendance_date', $range);

        return [
            'present_records' => $present()->count(),
            'unique_attendees' => $present()->distinct()->count('id_anggota'),
            'service_dates' => $present()->distinct()->count('attendance_date'),
            'absent_records' => $this->attendanceQuery($timeIds)->where('status', 'Absent')->whereBetween('attendance_date', $range)->count(),
        ];
    }

    /**
     * @return array{total: int, names: list<array{name: string, date: string}>}
     */
    public function newcomersBetween(User $user, Carbon $start, Carbon $end, int $limit = 10): array
    {
        $timeIds = $this->assignedTimeIds($user, $this->accessFor($user));
        $query = fn (): Builder => $this->newcomerQuery($timeIds)->whereBetween('tgl_datang', [$start->toDateString(), $end->toDateString()]);

        return [
            'total' => $query()->count(),
            'names' => $query()
                ->orderByDesc('tgl_datang')
                ->limit($limit)
                ->get(['nama_lengkap', 'tgl_datang'])
                ->map(fn ($newcomer): array => [
                    'name' => (string) $newcomer->nama_lengkap,
                    'date' => $newcomer->tgl_datang ? Carbon::parse($newcomer->tgl_datang)->locale('id')->translatedFormat('d F Y') : '-',
                ])
                ->all(),
        ];
    }

    public function newMembersBetween(User $user, Carbon $start, Carbon $end): int
    {
        $timeIds = $this->assignedTimeIds($user, $this->accessFor($user));

        return $this->memberQuery($timeIds)
            ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->count();
    }

    /**
     * @return list<array{title: string, date: string, time: ?string, location: ?string}>
     */
    public function eventsBetween(Carbon $start, Carbon $end, int $limit = 10): array
    {
        return Event::query()
            ->whereBetween('event_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('event_date')
            ->orderBy('event_time')
            ->limit($limit)
            ->get(['event_title', 'event_date', 'event_time', 'event_location'])
            ->map(fn (Event $event): array => [
                'title' => (string) $event->event_title,
                'date' => Carbon::parse($event->event_date)->locale('id')->translatedFormat('l, d F Y'),
                'time' => $event->event_time ? substr((string) $event->event_time, 0, 5) : null,
                'location' => $event->event_location ?: null,
            ])
            ->all();
    }

    /**
     * @return list<array{name: string, date: string}>
     */
    public function birthdaysBetween(User $user, Carbon $start, Carbon $end, int $limit = 15): array
    {
        $timeIds = $this->assignedTimeIds($user, $this->accessFor($user));
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->endOfDay();

        return $this->memberQuery($timeIds)
            ->whereNotNull('tgl_lahir')
            ->get(['nama', 'tgl_lahir'])
            ->map(function (Anggota $member) use ($start): ?array {
                try {
                    $birthDate = Carbon::parse($member->tgl_lahir);
                } catch (\Throwable) {
                    return null;
                }

                $next = $birthDate->copy()->setYear($start->year);
                if ($birthDate->month === 2 && $birthDate->day === 29 && ! $next->isLeapYear()) {
                    $next = Carbon::create($start->year, 3, 1);
                }
                if ($next->lt($start)) {
                    $next->addYear();
                }

                return ['name' => (string) $member->nama, 'next' => $next];
            })
            ->filter(fn (?array $row): bool => $row !== null && $row['next']->between($start, $end))
            ->sortBy(fn (array $row) => $row['next']->timestamp)
            ->take($limit)
            ->map(fn (array $row): array => [
                'name' => $row['name'],
                'date' => $row['next']->locale('id')->translatedFormat('l, d F'),
            ])
            ->values()
            ->all();
    }

    private function personLookupName(string $question): ?string
    {
        if (
            preg_match('/\b(?:cari(?:kan)?|temukan|find|search)\b/iu', $question) !== 1
            || preg_match('/\b(?:data|jemaat|anggota|pengguna|akun|user|bernama|nama)\b/iu', $question) !== 1
        ) {
            return null;
        }

        if (preg_match('/\b(?:bernama|dengan\s+nama|nama(?:nya)?)\s+([^?!\r\n]+)/iu', $question, $matches) !== 1) {
            preg_match('/\b(?:berhubungan\s+dengan|terkait\s+dengan|tentang)\s+([^?!\r\n]+)/iu', $question, $matches);
        }

        $name = trim($matches[1] ?? '', " \t\n\r\0\x0B.,;:\"'");

        return mb_strlen($name) >= 2 && mb_strlen($name) <= 100 ? $name : null;
    }

    /**
     * @return array{
     *     is_super_admin: bool,
     *     member_data: bool,
     *     attendance_data: bool,
     *     class_data: bool,
     *     visit_recommendations: bool,
     *     user_data: bool,
     *     newcomer_data: bool,
     *     event_data: bool,
     *     accessible_pages: list<array{name: string, path: string}>
     * }
     */
    public function accessFor(User $user): array
    {
        $isSuperAdmin = $user->hasRole('super_admin');
        $can = fn (string $permission): bool => $isSuperAdmin || $user->can($permission);
        $canSeeMembers = $can('view_any_anggota');
        $canSeeAttendance = $can('view_any_attendance');
        $canSeeClasses = $can('view_any_anggota::kelas') || $can('view_any_kelas');
        $canSeeVisits = $canSeeMembers && $canSeeAttendance && $can('view_any_kunjungan::aj');
        $pages = [
            ['name' => 'Pengguna', 'path' => '/admin/users', 'permission' => 'view_any_user'],
            ['name' => 'Data jemaat', 'path' => '/admin/anggotas', 'permission' => 'view_any_anggota'],
            ['name' => 'Absensi jemaat', 'path' => '/admin/attendances', 'permission' => 'view_any_attendance'],
            ['name' => 'Laporan kehadiran ibadah', 'path' => '/admin/laporan-kehadiran-ibadah', 'permission' => 'view_any_attendance'],
            ['name' => 'Pendatang baru', 'path' => '/admin/new-commers', 'permission' => 'view_any_new::commers'],
            ['name' => 'Anggota kelas', 'path' => '/admin/anggota-kelas', 'permission' => 'view_any_anggota::kelas'],
            ['name' => 'Kelas', 'path' => '/admin/kelass', 'permission' => 'view_any_kelas'],
            ['name' => 'Kunjungan jemaat', 'path' => '/admin/kunjungan-aj', 'permission' => 'view_any_kunjungan::aj'],
            ['name' => 'Kegiatan', 'path' => '/admin/events', 'permission' => 'view_any_event'],
        ];

        return [
            'is_super_admin' => $isSuperAdmin,
            'member_data' => $canSeeMembers,
            'attendance_data' => $canSeeAttendance,
            'class_data' => $canSeeClasses,
            'visit_recommendations' => $canSeeVisits,
            'user_data' => $can('view_any_user'),
            'newcomer_data' => $can('view_any_new::commers'),
            'event_data' => $can('view_any_event'),
            'accessible_pages' => collect($pages)
                ->filter(fn (array $page): bool => $can($page['permission']))
                ->map(fn (array $page): array => ['name' => $page['name'], 'path' => $page['path']])
                ->values()
                ->all(),
        ];
    }

    /**
     * Rekomendasi kunjungan sesuai hak akses dan cakupan TIME pengguna.
     * Mengembalikan null bila pengguna tidak berhak melihatnya.
     *
     * @return list<array{name: string, absences: int, last_absence: string}>|null
     */
    public function visitRecommendationsFor(User $user): ?array
    {
        $access = $this->accessFor($user);

        if (! $access['visit_recommendations']) {
            return null;
        }

        return $this->visitRecommendations($this->assignedTimeIds($user, $access));
    }

    /**
     * TIME yang membatasi cakupan data. Kosong berarti tidak dibatasi
     * (super admin, atau pengguna yang tidak terhubung ke TIME mana pun —
     * sama seperti perilaku halaman admin).
     *
     * @param  array<string, mixed>  $access
     */
    private function assignedTimeIds(User $user, array $access): Collection
    {
        if ($access['is_super_admin'] || ! ($access['member_data'] || $access['attendance_data'] || $access['newcomer_data'])) {
            return collect();
        }

        return $user->times()->pluck('time.id');
    }

    /**
     * @return list<array{name: string, absences: int, last_absence: string}>
     */
    private function visitRecommendations(Collection $assignedTimeIds): array
    {
        $memberIds = $this->memberQuery($assignedTimeIds)->select('id');
        $recommendations = Attendance::query()
            ->selectRaw('id_anggota, COUNT(*) AS absences, MAX(attendance_date) AS last_absence')
            ->where('status', 'Absent')
            ->whereBetween('attendance_date', [today()->subDays(MemberProgressionRules::INACTIVE_WINDOW_DAYS - 1)->toDateString(), today()->toDateString()])
            ->whereIn('id_anggota', $memberIds)
            ->groupBy('id_anggota')
            ->havingRaw('COUNT(*) >= ?', [MemberProgressionRules::INACTIVE_ABSENCE_SESSIONS])
            ->orderByDesc('absences')
            ->limit(10)
            ->get();

        $names = Anggota::query()
            ->whereIn('id', $recommendations->pluck('id_anggota'))
            ->pluck('nama', 'id');

        return $recommendations
            ->map(fn ($row): array => [
                'name' => $names[$row->id_anggota] ?? 'Jemaat',
                'absences' => (int) $row->absences,
                'last_absence' => Carbon::parse($row->last_absence)->locale('id')->translatedFormat('d F Y'),
            ])
            ->all();
    }

    private function presentCount(Collection $assignedTimeIds, Carbon $start, Carbon $end): int
    {
        return $this->attendanceQuery($assignedTimeIds)
            ->where('status', 'Present')
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->count();
    }

    /**
     * Ringkasan profil (jenis kelamin, status nikah, rentang usia, pendidikan) dari anggota yang boleh
     * dilihat pengguna (izin + TIME lewat memberQuery). Hanya jumlah per nilai yang diambil dari basis data.
     *
     * @return array<string, array<string, int|string>>
     */
    private function profileAggregates(Collection $assignedTimeIds, Carbon $today): array
    {
        $countBy = fn (string $column): array => $this->memberQuery($assignedTimeIds)
            ->selectRaw("COALESCE($column, '') AS v, COUNT(*) AS n")
            ->groupBy('v')
            ->pluck('n', 'v')
            ->map(fn ($n) => (int) $n)
            ->all();

        $ages = $this->memberQuery($assignedTimeIds)
            ->selectRaw('TIMESTAMPDIFF(YEAR, tgl_lahir, ?) AS age, COUNT(*) AS n', [$today->toDateString()])
            ->groupBy('age')
            ->get();
        $ageRaw = [];
        foreach ($ages as $row) {
            $group = ProfileAggregates::ageGroup($row->age === null ? null : (int) $row->age);
            $ageRaw[$group] = ($ageRaw[$group] ?? 0) + (int) $row->n;
        }

        return ProfileAggregates::build($countBy('jk'), $countBy('status_nikah'), $ageRaw, $countBy('pend_akhir'));
    }

    private function memberQuery(Collection $assignedTimeIds): Builder
    {
        $query = Anggota::query();

        if ($assignedTimeIds->isNotEmpty()) {
            $query->whereIn('id_time', $assignedTimeIds);
        }

        return $query;
    }

    private function newcomerQuery(Collection $assignedTimeIds): Builder
    {
        $query = NewCommers::query();

        if ($assignedTimeIds->isNotEmpty()) {
            $query->whereIn('id_time', $assignedTimeIds);
        }

        return $query;
    }

    private function attendanceQuery(Collection $assignedTimeIds): Builder
    {
        $query = Attendance::query();

        if ($assignedTimeIds->isNotEmpty()) {
            $query->whereIn('id_anggota', Anggota::query()
                ->whereIn('id_time', $assignedTimeIds)
                ->select('id'));
        }

        return $query;
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
