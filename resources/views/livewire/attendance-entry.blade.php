<section class="page max-w-6xl">
    <div class="page-head">
        <div>
            <h1 class="page-title">{{ $labels['title'] }}</h1>
            <p class="page-subtitle">{{ $labels['subtitle'] }}</p>
        </div>
        <a href="{{ route($labels['indexRoute'], array_filter(['tanggal' => $attendance_date, 'jenis' => $id_attendance_type])) }}" class="btn-secondary">
            Lihat daftar absensi
        </a>
    </div>

    <section class="card grid items-start gap-5 p-5 sm:p-6 md:grid-cols-3" aria-label="Ibadah">
        <div>
            @if ($selectedType)
                <span class="form-label">Jenis ibadah</span>
                <div class="flex items-center gap-2">
                    <span class="min-w-0 flex-1 rounded-lg bg-brand-50 px-3.5 py-2.5 text-sm font-semibold">{{ $selectedType->name }}</span>
                    <button type="button" wire:click="clearType" class="btn-secondary">Ganti</button>
                </div>
            @else
                <label for="type-search" class="form-label">Jenis ibadah</label>
                <input id="type-search" type="search" autocomplete="off" wire:model.live.debounce.300ms="typeSearch"
                    placeholder="Cari jenis ibadah" class="form-control">
                <p class="form-hint">{{ trim($typeSearch) === '' ? 'Paling baru dipakai' : ($types->isEmpty() ? 'Tidak ditemukan' : 'Hasil pencarian') }}</p>
                <div class="mt-2 space-y-1.5">
                    @foreach ($types as $type)
                        <button type="button" wire:key="type-{{ $type->id }}" wire:click="chooseType({{ $type->id }})"
                            class="block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-left text-sm font-semibold transition hover:border-brand-500 hover:bg-brand-50">{{ $type->name }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <label for="attendance-date" class="form-label">Tanggal ibadah</label>
            <input id="attendance-date" type="date" wire:model.live="attendance_date" class="form-control">
            <p class="form-hint">{{ $dateLabel }}{{ $isToday ? ' (hari ini)' : '' }}</p>
        </div>

        <div>
            @if ($autoTime)
                <span class="form-label">Waktu</span>
                <div class="flex items-center gap-2" wire:key="auto-time">
                    <span class="flex-1 rounded-lg bg-brand-50 px-3.5 py-2.5 text-sm font-semibold tabular-nums"
                        x-data="{ jam: '', timer: null, isi() { this.jam = new Intl.DateTimeFormat('en-GB', { timeZone: @js(config('app.church_timezone')), hour: '2-digit', minute: '2-digit' }).format(new Date()).replace(':', '.') }, init() { this.isi(); this.timer = setInterval(() => this.isi(), 10000) }, destroy() { clearInterval(this.timer) } }">
                        Otomatis, <span x-text="jam" wire:ignore></span></span>
                    <button type="button" wire:click="useManualTime" class="btn-secondary">Ubah</button>
                </div>
                <p class="form-hint">Jam saat nama dicatat</p>
            @else
                <label for="attendance-time" class="form-label">Waktu</label>
                <input id="attendance-time" type="time" wire:key="manual-time" wire:model.live.debounce.300ms="attendance_time" class="form-control">
                <p class="form-hint">{{ $isToday ? 'Dipakai untuk semua nama berikutnya' : 'Bukan hari ini, jadi pilih jamnya sendiri' }}</p>
            @endif
        </div>
    </section>

    <div class="grid items-start gap-5 lg:grid-cols-2">
        {{-- Enter hanya mencatat nama yang sedang disorot untuk kata kunci yang sama dengan isi kotak. --}}
        <section class="card p-5 sm:p-6" aria-label="Catat kehadiran" x-data
            x-on:fokus-cari.window="$nextTick(() => $refs.cari.focus())">
            <label for="member-search" class="section-title mb-2.5 block">Siapa yang hadir?</label>
            <input id="member-search" type="text" autocomplete="off" x-ref="cari" wire:model.live.debounce.250ms="search"
                x-on:keydown.enter.prevent="if (! $event.repeat && $refs.hasil.dataset.kata === $el.value) $refs.hasil.querySelector('[data-teratas]')?.click()"
                placeholder="Ketik nama depan atau belakang" class="form-control py-3 text-base">
            <p role="status" @class([
                'mt-2 text-sm',
                'font-medium text-rose-600' => $noticeIsError,
                'font-medium text-emerald-700' => $notice !== '' && !$noticeIsError,
                'text-slate-500' => $notice === '',
            ])>
                @if ($notice !== '')
                    {{ $notice }}
                @elseif (!$searchReady)
                    Ketik minimal 2 huruf.
                @elseif ($results->isEmpty())
                    Nama tidak ditemukan.
                @elseif ($resultTotal > $results->count())
                    {{ $results->count() }} dari {{ $resultTotal }} nama cocok. Ketik lebih lengkap untuk mempersempit.
                @else
                    {{ $resultTotal }} nama cocok
                @endif
            </p>
            <div class="mt-3 space-y-1.5" x-ref="hasil" data-kata="{{ $search }}">
                @foreach ($results as $member)
                    <button type="button" wire:key="member-{{ $member['id'] }}" wire:click="record({{ $member['id'] }})"
                        wire:loading.class="pointer-events-none" wire:target="record" @disabled($member['recorded'] || $member['blocked'])
                        @if ($member['top']) data-teratas @endif @class([
                            'flex min-h-14 w-full items-center justify-between gap-3 rounded-lg border px-3.5 py-2 text-left transition',
                            'cursor-default border-slate-200 bg-slate-100' => $member['recorded'] || $member['blocked'],
                            'border-brand-500 bg-brand-50 hover:bg-brand-100' => $member['top'],
                            'border-slate-300 bg-white hover:bg-brand-50' => !$member['recorded'] && !$member['blocked'] && !$member['top'],
                        ])>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-900">{{ $member['name'] }}</span>
                            <span class="block text-xs text-slate-500">{{ $member['info'] }}</span>
                        </span>
                        @if ($member['recorded'])
                            <span @class(['shrink-0 text-xs font-semibold', 'text-emerald-700' => $member['present'], 'text-rose-600' => !$member['present']])>{{ $member['present'] ? 'Sudah hadir' : 'Tercatat tidak hadir' }}</span>
                        @elseif ($member['blocked'])
                            <span class="shrink-0 text-xs font-semibold text-slate-600">Catat di Absensi Jemaat</span>
                        @elseif ($member['top'])
                            <span class="hidden shrink-0 text-xs font-semibold text-brand-700 sm:inline">Tekan Enter</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </section>

        <section class="card p-5 sm:p-6" aria-label="Sudah hadir">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="section-title">Sudah hadir</h2>
                <span class="text-2xl font-bold tabular-nums text-brand-700">{{ number_format($presentTotal, 0, ',', '.') }}</span>
            </div>
            <p class="section-subtitle">
                @if (!$selectedType)
                    Pilih jenis ibadah untuk melihat daftarnya.
                @elseif ($presentTotal === 0)
                    Belum ada yang dicatat untuk ibadah ini.
                @else
                    {{ $selectedType->name }}, {{ $dateLabel }}
                @endif
            </p>
            @if ($present)
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($present as $record)
                        <li wire:key="present-{{ $record->id }}" class="flex items-center justify-between gap-3 py-2">
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-slate-900">{{ $record->anggota?->{$record->anggota->kolomNama()} ?? '-' }}</span>
                                <span class="block text-xs tabular-nums text-slate-500">Pukul {{ str_replace(':', '.', substr((string) $record->attendance_time, 0, 5)) }}</span>
                            </span>
                            @can('delete', $record)
                                <button type="button" wire:click="undo({{ $record->id }})" wire:confirm="Batalkan kehadiran ini?"
                                    aria-label="Batalkan kehadiran {{ $record->anggota?->{$record->anggota->kolomNama()} }}" class="row-action-danger">Batalkan</button>
                            @endcan
                        </li>
                    @endforeach
                </ul>
                <div class="mt-3">{{ $present->links(data: ['scrollTo' => false]) }}</div>
            @endif
        </section>
    </div>
</section>
