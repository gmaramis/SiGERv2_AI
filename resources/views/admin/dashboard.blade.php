<x-admin-layout title="Dashboard">
    @php
        $authUser = auth()->user();
        $isSuperAdmin = $authUser->hasRole('super_admin');
        $can = fn(string $permission): bool => $isSuperAdmin || $authUser->can($permission);
        $canMembers = $can('view_any_anggota');
        $canAttendance = $can('view_any_attendance');
        $canNewcomers = $can('view_any_new::commers');
        $canEvents = $can('view_any_event');

        $today = today();
        $weekStart = now()->startOfWeek();
        $lastWeekStart = $weekStart->copy()->subWeek();
        $monthStart = now()->startOfMonth();
        $lastMonthStart = $monthStart->copy()->subMonth();

        $compare = static function (int $current, int $previous): array {
            if ($previous === 0) {
                return [$current ? 'Data baru pada periode ini' : 'Sama dengan periode sebelumnya', $current ? 'up' : null];
            }
            $change = (int) round((($current - $previous) / $previous) * 100);
            if ($change === 0) {
                return ['Sama dengan periode sebelumnya', null];
            }

            return [($change > 0 ? '+' : '−') . abs($change) . '% dari periode sebelumnya', $change > 0 ? 'up' : 'down'];
        };

        if ($canMembers) {
            $membersTotal = \App\Models\Anggota::where('stat_anggota', 'Jemaat Tetap')->count();
            $membersNow = \App\Models\Anggota::where('stat_anggota', 'Jemaat Tetap')
                ->whereBetween('created_at', [$monthStart, now()->endOfMonth()])
                ->count();
            $birthdays = \App\Models\Anggota::whereNotNull('tgl_lahir')
                ->get(['id', 'nama', 'tgl_lahir'])
                ->map(function ($member) {
                    $birthday = \Illuminate\Support\Carbon::parse($member->tgl_lahir)->setYear(today()->year);
                    if ($birthday->lt(today())) {
                        $birthday->addYear();
                    }
                    $member->setAttribute('next_birthday', $birthday);

                    return $member;
                })
                ->filter(fn($member) => $member->next_birthday->between(today(), today()->addDays(6)->endOfDay()))
                ->sortBy('next_birthday')
                ->take(6);
            $recentMembers = \App\Models\Anggota::latest('id')
                ->take(5)
                ->get(['id', 'nama', 'stat_anggota', 'created_at']);
        }

        if ($canAttendance) {
            $attendanceNow = \App\Models\Attendance::where('status', 'Present')
                ->whereBetween('attendance_date', [$weekStart->toDateString(), now()->endOfWeek()->toDateString()])
                ->count();
            $attendanceBefore = \App\Models\Attendance::where('status', 'Present')
                ->whereBetween('attendance_date', [$lastWeekStart->toDateString(), $weekStart->copy()->subDay()->toDateString()])
                ->count();
            $attendanceSeries = collect(range(7, 0))->map(function (int $weeksAgo): array {
                $start = now()->startOfWeek()->subWeeks($weeksAgo);

                return [
                    'label' => $start->locale('id')->translatedFormat('d M'),
                    'range' =>
                        $start->locale('id')->translatedFormat('d M') .
                        ' – ' .
                        $start->copy()->endOfWeek()->locale('id')->translatedFormat('d M Y'),
                    'count' => \App\Models\Attendance::where('status', 'Present')
                        ->whereBetween('attendance_date', [$start->toDateString(), $start->copy()->endOfWeek()->toDateString()])
                        ->count(),
                ];
            });
            $chartMax = max(1, (int) $attendanceSeries->max('count'));
        }

        if ($canNewcomers) {
            $newcomersNow = \App\Models\NewCommers::whereBetween('tgl_datang', [
                $monthStart->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])->count();
            $newcomersBefore = \App\Models\NewCommers::whereBetween('tgl_datang', [
                $lastMonthStart->toDateString(),
                $monthStart->copy()->subDay()->toDateString(),
            ])->count();
        }

        if ($canEvents) {
            $upcomingEvents = \App\Models\Event::whereBetween('event_date', [
                $today->toDateString(),
                $today->copy()->addDays(30)->toDateString(),
            ])
                ->orderBy('event_date')
                ->orderBy('event_time')
                ->take(5)
                ->get();
            $upcomingCount = \App\Models\Event::whereBetween('event_date', [
                $today->toDateString(),
                $today->copy()->addDays(30)->toDateString(),
            ])->count();
        }

        $quickLinks = collect([
            ['anggotas.index', 'Data Jemaat', 'users', 'view_any_anggota'],
            ['attendances.index', 'Absensi', 'clipboard-check', 'view_any_attendance'],
            ['new-commers.index', 'Pendatang Baru', 'user-plus', 'view_any_new::commers'],
            ['events.index', 'Kegiatan', 'calendar', 'view_any_event'],
            ['kunjungan-aj.index', 'Kunjungan', 'map-pin', 'view_any_kunjungan::aj'],
            ['surat-nikah.index', 'Surat Nikah', 'file', 'view_any_surat::nikah'],
        ])->filter(fn($link) => Route::has($link[0]) && $can($link[3]));

        $hour = (int) now()->format('H');
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
    @endphp

    <section class="page" aria-labelledby="dashboard-heading">
        {{-- Sambutan --}}
        <div class="relative overflow-hidden rounded-2xl bg-ink-950 px-6 py-7 text-white shadow-raised sm:px-8">
            <div class="pointer-events-none absolute -right-16 -top-24 size-72 rounded-full bg-brand-500/25 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 right-48 size-56 rounded-full bg-cyan-400/10 blur-3xl"></div>
            <div class="relative flex flex-col justify-between gap-6 md:flex-row md:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-300">
                        {{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
                    <h1 id="dashboard-heading" class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-[1.75rem]">
                        {{ $greeting }}, {{ \Illuminate\Support\Str::of($authUser->name)->explode(' ')->first() }}</h1>
                    <p class="mt-1.5 text-sm text-slate-400">Berikut ringkasan pelayanan GSJA Kairos Manado hari ini.</p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    @if (Route::has('anggotas.create') && $can('create_anggota'))
                        <a href="{{ route('anggotas.create') }}" class="btn border-white bg-white text-ink-950 hover:bg-brand-50">
                            <x-icon name="plus" class="size-4" />
                            Jemaat Baru
                        </a>
                    @endif
                    @if (Route::has('events.create') && $can('create_event'))
                        <a href="{{ route('events.create') }}" class="btn border-white/15 bg-white/10 text-white hover:bg-white/15">
                            <x-icon name="calendar" class="size-4" />
                            Kegiatan Baru
                        </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Statistik --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @if ($canMembers)
                <x-stat-card label="Jemaat Tetap" :value="number_format($membersTotal, 0, ',', '.')" :change="$membersNow . ' ditambahkan bulan ini'" icon="users" tone="brand" />
            @endif
            @if ($canAttendance)
                @php [$text, $trend] = $compare($attendanceNow, $attendanceBefore); @endphp
                <x-stat-card label="Kehadiran Minggu Ini" :value="number_format($attendanceNow, 0, ',', '.')" :change="$text" :trend="$trend" icon="clipboard-check"
                    tone="emerald" />
            @endif
            @if ($canNewcomers)
                @php [$text, $trend] = $compare($newcomersNow, $newcomersBefore); @endphp
                <x-stat-card label="Pendatang Baru Bulan Ini" :value="number_format($newcomersNow, 0, ',', '.')" :change="$text" :trend="$trend" icon="user-plus"
                    tone="violet" />
            @endif
            @if ($canEvents)
                <x-stat-card label="Kegiatan 30 Hari ke Depan" :value="number_format($upcomingCount, 0, ',', '.')" change="Agenda yang sudah dijadwalkan" icon="calendar"
                    tone="amber" />
            @endif
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.65fr)_minmax(320px,1fr)]">
            @if ($canAttendance)
                <x-card padding="p-0">
                    <div class="card-header">
                        <div>
                            <h2 class="section-title">Tren Kehadiran Ibadah</h2>
                            <p class="section-subtitle">Jumlah catatan hadir per minggu · 8 minggu terakhir</p>
                        </div>
                        @if (Route::has('laporan-kehadiran-ibadah'))
                            <a href="{{ route('laporan-kehadiran-ibadah') }}" class="btn-secondary btn-sm">Lihat laporan<x-icon
                                    name="arrow-up-right" class="size-3.5" />
                            </a>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="flex h-64 items-end gap-2 sm:gap-4" role="img"
                            aria-label="Grafik batang kehadiran delapan minggu terakhir">
                            @foreach ($attendanceSeries as $week)
                                @php $height = $week['count'] > 0 ? max(4, round($week['count'] / $chartMax * 100)) : 0; @endphp
                                <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2"
                                    title="{{ $week['range'] }}: {{ number_format($week['count'], 0, ',', '.') }} catatan hadir">
                                    <span
                                        class="text-[11px] font-semibold tabular-nums text-slate-500 group-hover:text-brand-700">{{ number_format($week['count'], 0, ',', '.') }}</span>
                                    <div class="relative w-full max-w-[56px] flex-1">
                                        <div @class([
                                            'absolute inset-x-0 bottom-0 rounded-t-md transition-all duration-300',
                                            'bg-brand-600 group-hover:bg-brand-700' => $loop->last,
                                            'bg-brand-200 group-hover:bg-brand-300' => !$loop->last,
                                        ]) style="height: {{ $height }}%"></div>
                                        <div class="absolute inset-x-0 bottom-0 h-px bg-slate-200"></div>
                                    </div>
                                    <span @class([
                                        'text-[11px] whitespace-nowrap',
                                        'font-semibold text-slate-800' => $loop->last,
                                        'text-slate-500' => !$loop->last,
                                    ])>{{ $week['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </x-card>
            @endif

            @if ($canEvents)
                <x-card padding="p-0">
                    <div class="card-header">
                        <div>
                            <h2 class="section-title">Kegiatan Mendatang</h2>
                            <p class="section-subtitle">Agenda 30 hari ke depan</p>
                        </div>
                        <a href="{{ route('events.index') }}" class="btn-icon" aria-label="Lihat semua kegiatan">
                            <x-icon name="arrow-up-right" class="size-4" />
                        </a>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($upcomingEvents as $event)
                            @php $eventDate = \Illuminate\Support\Carbon::parse($event->event_date)->locale('id'); @endphp
                            <li class="flex items-center gap-4 px-5 py-3.5 sm:px-6">
                                <div
                                    class="flex w-12 shrink-0 flex-col items-center rounded-xl border border-brand-100 bg-brand-50 py-1.5 text-brand-700">
                                    <span
                                        class="text-[10px] font-bold uppercase tracking-wide">{{ $eventDate->translatedFormat('M') }}</span>
                                    <span class="text-lg font-bold leading-none">{{ $eventDate->format('d') }}</span>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800">{{ $event->event_title }}</p>
                                    <p class="mt-1 flex items-center gap-3 text-xs text-slate-500">
                                        <span class="inline-flex items-center gap-1">
                                            <x-icon name="clock" class="size-3.5" />
                                            {{ $event->event_time ? \Illuminate\Support\Str::of($event->event_time)->substr(0, 5) : '—' }}</span>
                                        <span class="inline-flex min-w-0 items-center gap-1 truncate">
                                            <x-icon name="map-pin" class="size-3.5 shrink-0" />
                                            <span class="truncate">{{ $event->event_location ?: 'Lokasi belum ditentukan' }}</span></span>
                                    </p>
                                </div>
                            </li>
                        @empty
                            <li><x-empty-state title="Belum ada agenda" description="Kegiatan 30 hari ke depan akan tampil di sini."
                                    icon="calendar" /></li>
                        @endforelse
                    </ul>
                </x-card>
            @endif
        </div>

        @if ($canMembers)
            <div class="grid gap-6 lg:grid-cols-2">
                <x-card padding="p-0">
                    <div class="card-header">
                        <div>
                            <h2 class="section-title">Ulang Tahun Minggu Ini</h2>
                            <p class="section-subtitle">Jemaat yang berulang tahun dalam 7 hari ke depan</p>
                        </div>
                        <a href="{{ route('ulang-tahun.index') }}"
                            class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-brand-700 transition hover:text-brand-800">
                            Lihat per bulan
                            <x-icon name="chevron-right" class="size-3.5" />
                        </a>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($birthdays as $member)
                            @php $isToday = $member->next_birthday->isToday(); @endphp
                            <li class="flex items-center justify-between gap-3 px-5 py-3 sm:px-6">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span
                                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-rose-50 text-xs font-bold text-rose-600">{{ mb_strtoupper(mb_substr($member->nama, 0, 1)) }}</span>
                                    <span class="truncate text-sm font-medium text-slate-800">{{ $member->nama }}</span>
                                </div>
                                @if ($isToday)
                                    <x-badge tone="danger">Hari ini</x-badge>
                                @else
                                    <span
                                        class="shrink-0 text-xs font-medium text-slate-500">{{ $member->next_birthday->locale('id')->translatedFormat('l, d M') }}</span>
                                @endif
                            </li>
                        @empty
                            <li><x-empty-state title="Tidak ada ulang tahun" description="Belum ada jemaat yang berulang tahun minggu ini."
                                    icon="cake" /></li>
                        @endforelse
                    </ul>
                </x-card>

                <x-card padding="p-0">
                    <div class="card-header">
                        <div>
                            <h2 class="section-title">Data Jemaat Terbaru</h2>
                            <p class="section-subtitle">Lima data anggota yang terakhir ditambahkan</p>
                        </div>
                        <a href="{{ route('anggotas.index') }}" class="btn-icon" aria-label="Lihat daftar jemaat">
                            <x-icon name="arrow-up-right" class="size-4" />
                        </a>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($recentMembers as $member)
                            <li class="flex items-center justify-between gap-3 px-5 py-3 sm:px-6">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span
                                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">{{ mb_strtoupper(mb_substr($member->nama, 0, 1)) }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-slate-800">{{ $member->nama }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            {{ $member->created_at ? 'Ditambahkan ' . $member->created_at->locale('id')->diffForHumans() : 'Tanggal tidak tercatat' }}
                                        </p>
                                    </div>
                                </div>
                                @if ($member->stat_anggota)
                                    <x-badge :tone="$member->stat_anggota === 'Jemaat Tetap' ? 'active' : 'brand'">{{ $member->stat_anggota }}</x-badge>
                                @endif
                            </li>
                        @empty
                            <li><x-empty-state title="Belum ada data jemaat" description="Jemaat terbaru akan tampil di sini."
                                    icon="users" /></li>
                        @endforelse
                    </ul>
                </x-card>
            </div>
        @endif

        @if ($quickLinks->isNotEmpty())
            <x-card>
                <h2 class="section-title">Akses Cepat</h2>
                <p class="section-subtitle">Menu yang paling sering digunakan</p>
                <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ($quickLinks as [$routeName, $label, $icon])
                        <a href="{{ route($routeName) }}"
                            class="group flex flex-col items-start gap-3 rounded-xl border border-slate-200 p-4 transition duration-150 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-raised">
                            <span
                                class="flex size-10 items-center justify-center rounded-lg bg-slate-100 text-slate-600 transition group-hover:bg-brand-600 group-hover:text-white">
                                <x-icon :name="$icon" class="size-5" />
                            </span>
                            <span class="text-sm font-semibold text-slate-700 group-hover:text-slate-900">{{ $label }}</span>
                        </a>
                    @endforeach
                </div>
            </x-card>
        @endif

        @if (!$canMembers && !$canAttendance && !$canNewcomers && !$canEvents)
            <x-card>
                <x-empty-state title="Selamat datang di SIGER KAIROS"
                    description="Gunakan menu di sebelah kiri untuk membuka modul yang tersedia untuk akun Anda." icon="church" />
            </x-card>
        @endif
    </section>
</x-admin-layout>
