@php
    $groups = [
        'DATA JEMAAT' => [
            ['anggotas.index', 'Jemaat', 'users', 'view_any_anggota'],
            ['ulang-tahun.index', 'Ulang Tahun', 'cake', 'view_any_anggota'],
            ['member-update-list.index', 'Pemutakhiran Data', 'refresh', 'view_any_anggota'],
            ['anaks.index', 'Data Anak', 'baby', 'view_any_anak'],
            ['anggota-kelas.index', 'Anggota Kelas', 'user-check', 'view_any_anggota::kelas'],
            ['kelass.index', 'Kelas', 'book', 'view_any_kelas'],
            ['bidangs.index', 'Bidang', 'layers', 'view_any_bidang'],
        ],
        'KEHADIRAN' => [
            ['attendances.index', 'Absensi Jemaat', 'clipboard-check', 'view_any_attendance'],
            ['attendance-pb.index', 'Absensi Pendatang Baru', 'user-plus', 'view_any_attendance::pb'],
            ['attendance-users.index', 'Absensi Staff', 'id-card', 'view_any_attendance::user'],
            ['event-schedule-attendances.index', 'Absensi Kegiatan', 'calendar-check', 'view_any_event::schedule::attendance'],
            ['attendance-types.index', 'Jenis Absensi', 'settings', 'view_any_attendance::type'],
            ['laporan-kehadiran-ibadah', 'Laporan Kehadiran', 'chart', 'view_any_attendance'],
        ],
        'KEGIATAN' => [
            ['events.index', 'Daftar Kegiatan', 'calendar', 'view_any_event'],
            ['event-schedules.index', 'Jadwal Kegiatan', 'clock', 'view_any_event::schedule'],
            ['event-registrations.index', 'Registrasi', 'clipboard', 'view_any_event::registration'],
            ['event-certificates.index', 'Sertifikat', 'award', 'view_any_event::certificate'],
            ['setting-card', 'Pengaturan Kartu', 'id-card', 'view_any_event'],
        ],
        'PELAYANAN' => [
            ['new-commers.index', 'Pendatang Baru', 'user-plus', 'view_any_new::commers'],
            ['simpatisans.index', 'Simpatisan', 'heart', 'view_any_simpatisan'],
            ['kenaikan-status.index', 'Kenaikan Status', 'trending-up', 'view_any_anggota'],
            ['jadwals.index', 'Jadwal Kunjungan PB', 'calendar', 'view_any_jadwal'],
            ['kunjungans.index', 'Kunjungan PB', 'map-pin', 'view_any_kunjungan'],
            ['laporans.index', 'Laporan Kunjungan PB', 'file', 'view_any_laporan'],
            ['jadwal-aj.index', 'Jadwal Kunjungan Jemaat', 'calendar', 'view_any_jadwal::aj'],
            ['kunjungan-aj.index', 'Kunjungan Jemaat', 'map-pin', 'view_any_kunjungan::aj'],
            ['laporan-ajs.index', 'Laporan Kunjungan Jemaat', 'file', 'view_any_laporan::aj'],
            ['oikos.index', 'OIKOS', 'home', 'view_any_oikos'],
            ['daily-plannings.index', 'Rencana Harian', 'clipboard', 'view_any_daily::planning'],
            ['calendar', 'Kalender', 'calendar', 'view_any_daily::planning'],
        ],
        'DOKUMEN' => [
            ['baptisans.index', 'Surat Baptisan', 'droplet', 'view_any_baptisan'],
            ['pernikahans.index', 'Pernikahan', 'rings', 'view_any_pernikahan'],
            ['surat-nikah.index', 'Surat Nikah', 'file', 'view_any_surat::nikah'],
            ['surat-penyerahan-anak.index', 'Surat Penyerahan Anak', 'file', 'view_any_surat::penyerahan::anak'],
        ],
        'PENGATURAN' => [
            ['times.index', 'TIME', 'users', 'view_any_time'],
            ['time-requests.index', 'Permintaan TIME', 'send', 'view_any_time::request'],
            ['users.index', 'Pengguna', 'user', 'view_any_user'],
            ['permissions.index', 'Hak Akses', 'shield', 'view_any_permission'],
            ['fonntes.index', 'Fonnte (WhatsApp)', 'phone', 'view_any_fonnte'],
        ],
    ];

    $user = auth()->user();
    $isSuperAdmin = $user?->hasRole('super_admin') ?? false;
    $groups = collect($groups)
        ->map(
            fn(array $items) => collect($items)->filter(
                fn(array $item) => Route::has($item[0]) && ($isSuperAdmin || $user?->can($item[3])),
            ),
        )
        ->filter(fn($items) => $items->isNotEmpty());
    $isActive = fn(string $routeName): bool => request()->routeIs(
        $routeName,
        \Illuminate\Support\Str::beforeLast($routeName, '.index') . '.*',
    );
@endphp

<nav class="space-y-1" aria-label="Navigasi utama">
    <a href="{{ route('admin.dashboard') }}" @class([
        'nav-link',
        'nav-link-active' => request()->routeIs('admin.dashboard'),
    ])>
        <x-icon name="grid" class="size-[18px] shrink-0" />
        Dashboard
    </a>
    @if (Route::has('assistant.index'))
        <a href="{{ route('assistant.index') }}" @class([
            'nav-link',
            'nav-link-active' => request()->routeIs('assistant.index'),
        ])>
            <x-icon name="sparkles" class="size-[18px] shrink-0" />
            <span class="flex-1">Asisten Gereja</span>
            <span class="rounded-md bg-brand-500/15 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-brand-300">AI</span>
        </a>
    @endif

    @foreach ($groups as $heading => $items)
        @php $groupActive = $items->contains(fn ($item) => $isActive($item[0])); @endphp
        <details class="group/nav pt-4" @if ($groupActive || $loop->first) open @endif>
            <summary
                class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-md px-3 pb-1.5 text-[11px] font-semibold tracking-[0.08em] text-slate-500 transition hover:text-slate-300 [&::-webkit-details-marker]:hidden">
                <span>{{ $heading }}</span>
                <x-icon name="chevron-down" class="size-3.5 transition duration-200 group-open/nav:rotate-180" />
            </summary>
            <div class="space-y-0.5">
                @foreach ($items as [$routeName, $label, $icon, $permission])
                    <a href="{{ route($routeName) }}" @class(['nav-link', 'nav-link-active' => $isActive($routeName)])>
                        <x-icon :name="$icon" class="size-[18px] shrink-0 opacity-90" />
                        <span class="truncate">{{ $label }}</span>
                    </a>
                @endforeach
            </div>
        </details>
    @endforeach
</nav>
