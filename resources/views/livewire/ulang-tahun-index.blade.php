@php
    $isCurrentMonth = $month === today()->month;
@endphp

<section class="page" aria-labelledby="ulang-tahun-heading">
    <x-page-header title="Ulang Tahun Jemaat" description="Pantau jemaat yang berulang tahun setiap bulan dan kirimkan ucapan tepat waktu."
        :breadcrumbs="[['label' => 'Dashboard', 'url' => route('admin.dashboard')], ['label' => 'Data Jemaat'], ['label' => 'Ulang Tahun']]">
        <x-slot:actions>
            <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white shadow-sm">
                <button type="button" wire:click="previousMonth" aria-label="Bulan sebelumnya" title="Bulan sebelumnya"
                    class="flex size-10 items-center justify-center rounded-l-lg text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                    <x-icon name="chevron-left" class="size-4" />
                </button>
                <span class="min-w-32 border-x border-slate-200 px-3 text-center text-sm font-semibold text-slate-800">{{ $monthNames[$month] }}</span>
                <button type="button" wire:click="nextMonth" aria-label="Bulan berikutnya" title="Bulan berikutnya"
                    class="flex size-10 items-center justify-center rounded-r-lg text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                    <x-icon name="chevron-right" class="size-4" />
                </button>
            </div>
            @unless ($isCurrentMonth)
                <x-button variant="secondary" wire:click="setMonth({{ today()->month }})">Bulan ini</x-button>
            @endunless
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card :label="'Total ' . $monthNames[$month]" :value="number_format($summary['total'], 0, ',', '.')"
            :change="$status === 'Semua' ? 'Seluruh jemaat & simpatisan' : $status" icon="cake" tone="rose" />
        <x-stat-card label="Berulang Tahun Hari Ini" :value="$isCurrentMonth ? number_format($summary['today'], 0, ',', '.') : '–'"
            :change="today()->locale('id')->translatedFormat('l, d F Y')" icon="sparkles" tone="amber" />
        <x-stat-card label="Akan Datang" :value="number_format($summary['upcoming'], 0, ',', '.')"
            :change="$summary['upcoming'] > 0 ? 'Belum lewat tahun ini' : 'Semua sudah lewat'" icon="calendar" tone="brand" />
    </div>

    <x-card padding="p-0">
        <div class="card-header">
            <div>
                <h2 class="section-title">Sebaran per Bulan</h2>
                <p class="section-subtitle">Pilih bulan untuk melihat daftar jemaat yang berulang tahun</p>
            </div>
        </div>
        <nav class="grid grid-cols-4 gap-2 p-4 sm:grid-cols-6 sm:px-6 lg:grid-cols-12" aria-label="Pilih bulan">
            @foreach ($monthNames as $number => $name)
                @php
                    $active = $month === $number;
                    $count = $monthCounts[$number];
                    $height = max(6, (int) round($count / $maxMonthCount * 100));
                @endphp
                <button type="button" wire:click="setMonth({{ $number }})" wire:key="month-{{ $number }}"
                    aria-pressed="{{ $active ? 'true' : 'false' }}" title="{{ $name }}: {{ $count }} orang" @class([
                        'group flex min-w-0 flex-col items-center gap-2 rounded-lg border px-1 pb-2.5 pt-3 transition duration-150',
                        'border-brand-500 bg-brand-50 ring-2 ring-brand-500/15' => $active,
                        'border-transparent hover:border-slate-200 hover:bg-slate-50' => !$active,
                    ])>
                    <span class="flex h-16 w-full items-end justify-center" aria-hidden="true">
                        <span style="height: {{ $height }}%" @class([
                            'w-6 rounded-t-md transition-colors',
                            'bg-brand-600' => $active,
                            'bg-slate-200 group-hover:bg-slate-300' => !$active,
                        ])></span>
                    </span>
                    <span class="text-sm font-semibold tabular-nums {{ $active ? 'text-brand-800' : 'text-slate-900' }}">{{ $count }}</span>
                    <span class="flex items-center gap-1 text-xs font-medium {{ $active ? 'text-brand-700' : 'text-slate-500' }}">
                        {{ mb_substr($name, 0, 3) }}
                        @if ($number === today()->month)
                            <span class="size-1.5 rounded-full bg-rose-500" title="Bulan ini"></span>
                        @endif
                    </span>
                </button>
            @endforeach
        </nav>
    </x-card>

    <x-card padding="p-0" class="overflow-hidden">
        <div class="flex flex-col gap-4 border-b border-slate-200 p-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 id="ulang-tahun-heading" class="section-title">Daftar Ulang Tahun {{ $monthNames[$month] }} {{ $year }}</h2>
                <p class="section-subtitle">{{ number_format($members->count()) }} jemaat, diurutkan berdasarkan tanggal</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="inline-flex max-w-full gap-1 overflow-x-auto rounded-lg bg-slate-100 p-1" role="tablist" aria-label="Jenis keanggotaan">
                    @foreach ($statusOptions as $option)
                        <button type="button" role="tab" aria-selected="{{ $status === $option ? 'true' : 'false' }}"
                            wire:click="setStatus('{{ $option }}')" @class([
                                'shrink-0 rounded-md px-3 py-1.5 text-sm font-medium transition duration-150',
                                'bg-white text-brand-800 shadow-sm' => $status === $option,
                                'text-slate-600 hover:text-slate-900' => $status !== $option,
                            ])>{{ $option }}</button>
                    @endforeach
                </div>
                <div class="relative w-full sm:w-64">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                    <label for="ulang-tahun-search" class="sr-only">Cari jemaat</label>
                    <input id="ulang-tahun-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau telepon"
                        class="block w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20">
                </div>
            </div>
        </div>

        <div class="table-wrap" wire:loading.class="opacity-50" wire:target="search,setMonth,setStatus,previousMonth,nextMonth">
            <table class="table-base">
                <thead>
                    <tr>
                        <th scope="col" class="w-24">Tanggal</th>
                        <th scope="col">Nama Jemaat</th>
                        <th scope="col">Usia</th>
                        <th scope="col" class="hidden md:table-cell">Kontak</th>
                        <th scope="col">Keterangan</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    @forelse ($members as $member)
                        @php
                            $isToday = $member->birthday->isToday();
                            $isPast = !$isToday && $member->birthday->isPast();
                            $greeting = 'Selamat ulang tahun, ' . $member->nama . '! Kiranya Tuhan Yesus memberkati dan menyertai Anda selalu. — GSJA Kairos Manado';
                        @endphp
                        <tr wire:key="ultah-{{ $member->id }}" @class(['transition duration-150', 'bg-rose-50/70' => $isToday, 'hover:bg-slate-50' => !$isToday])>
                            <td class="whitespace-nowrap px-4 py-3 pl-5">
                                <div @class([
                                    'flex size-12 flex-col items-center justify-center rounded-lg ring-1 ring-inset',
                                    'bg-rose-600 text-white ring-rose-600' => $isToday,
                                    'bg-slate-50 text-slate-400 ring-slate-200' => $isPast,
                                    'bg-white text-slate-800 ring-slate-200' => !$isToday && !$isPast,
                                ])>
                                    <span class="text-base font-bold leading-none tabular-nums">{{ $member->birthday->format('d') }}</span>
                                    <span class="mt-1 text-[10px] font-semibold uppercase tracking-wide">{{ $member->birthday->locale('id')->translatedFormat('D') }}</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span @class([
                                        'flex size-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold ring-1 ring-inset',
                                        'bg-rose-100 text-rose-700 ring-rose-600/10' => $isToday,
                                        'bg-brand-50 text-brand-800 ring-brand-700/10' => !$isToday,
                                    ])>{{ mb_strtoupper(mb_substr($member->nama, 0, 1)) }}</span>
                                    <span class="min-w-0">
                                        <span class="block font-semibold {{ $isPast ? 'text-slate-600' : 'text-slate-900' }}">{{ $member->nama }}</span>
                                        <span class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500">
                                            <span @class([
                                                'size-1.5 rounded-full',
                                                'bg-brand-500' => $member->stat_anggota === 'Jemaat Tetap',
                                                'bg-amber-500' => $member->stat_anggota !== 'Jemaat Tetap',
                                            ])></span>
                                            {{ $member->stat_anggota }}
                                            @unless ($member->st_aktif)
                                                <span class="text-slate-300">·</span><span class="text-slate-400">Nonaktif</span>
                                            @endunless
                                        </span>
                                    </span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($member->turning_age)
                                    <span class="font-semibold tabular-nums text-slate-800">{{ $member->turning_age }}</span>
                                    <span class="text-xs text-slate-500">tahun</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="hidden whitespace-nowrap px-4 py-3 text-slate-600 md:table-cell">
                                @if ($member->no_telp)
                                    <span class="flex items-center gap-2"><x-icon name="phone" class="size-3.5 text-slate-400" />{{ $member->no_telp }}</span>
                                @else
                                    <span class="text-xs text-slate-400">Belum ada kontak</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($isToday)
                                    <x-badge tone="danger">Hari ini</x-badge>
                                @elseif ($isPast)
                                    <x-badge tone="inactive">Sudah lewat</x-badge>
                                @else
                                    @php $days = (int) today()->diffInDays($member->birthday); @endphp
                                    <x-badge tone="active">{{ $days === 1 ? 'Besok' : $days . ' hari lagi' }}</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 pr-5 text-right">
                                @if ($member->whatsapp)
                                    <a href="https://wa.me/{{ $member->whatsapp }}?text={{ rawurlencode($greeting) }}" target="_blank" rel="noopener"
                                        title="Kirim ucapan lewat WhatsApp"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700">
                                        <x-icon name="message" class="size-3.5" />
                                        Kirim ucapan
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-2">
                                <x-empty-state title="Tidak ada ulang tahun"
                                    description="{{ $search !== '' ? 'Tidak ada jemaat yang cocok dengan pencarian di bulan ini.' : 'Belum ada jemaat yang berulang tahun di bulan ' . $monthNames[$month] . '.' }}"
                                    icon="cake" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</section>
