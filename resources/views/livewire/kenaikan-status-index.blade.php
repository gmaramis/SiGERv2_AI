<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Kenaikan Status</h1>
            <p class="page-subtitle">
                Riwayat jemaat yang dinaikkan statusnya secara otomatis oleh sistem.
                @if ($lastRunAt)
                    Pemeriksaan terakhir: {{ $lastRunAt->translatedFormat('d F Y, H:i') }}.
                @else
                    Belum pernah ada pemeriksaan yang tercatat.
                @endif
            </p>
        </div>
        @if ($canRun)
            <button type="button" wire:click="runNow" wire:loading.attr="disabled" wire:target="runNow" class="btn-primary">
                <x-icon name="refresh" class="size-4" wire:loading.class="animate-spin" wire:target="runNow" />
                <span wire:loading.remove wire:target="runNow">Jalankan pemeriksaan sekarang</span>
                <span wire:loading wire:target="runNow">Memeriksa…</span>
            </button>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Pendatang → Simpatisan" :value="(int) ($totals['Simpatisan'] ?? 0)" icon="user-plus" tone="brand" />
        <x-stat-card label="Simpatisan → Jemaat Tetap" :value="(int) ($totals['Jemaat Tetap'] ?? 0)" icon="user-check" tone="emerald" />
        <x-stat-card label="Tertahan: data belum lengkap" :value="$pending->count()" icon="alert" tone="amber" />
        <x-stat-card label="Rekomendasi kunjungan" :value="$visits === null ? '–' : count($visits)" icon="map-pin" tone="rose" />
    </div>

    <details class="card group">
        <summary
            class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 text-sm font-semibold text-slate-800 sm:px-6 [&::-webkit-details-marker]:hidden">
            <span class="flex items-center gap-2">
                <x-icon name="info" class="size-4 text-brand-600" />
                Aturan yang dipakai sistem</span>
            <x-icon name="chevron-down" class="size-4 text-slate-400 transition group-open:rotate-180" />
        </summary>
        <div class="grid gap-4 border-t border-slate-100 px-5 py-4 text-sm text-slate-600 sm:px-6 md:grid-cols-3">
            <div>
                <p class="font-semibold text-slate-800">1. Pendatang Baru → Simpatisan</p>
                <p class="mt-1">Minimal {{ $rules['newcomerSessions'] }} tanggal hadir berbeda dalam {{ $rules['newcomerWindow'] }} hari
                    terakhir <strong>dan</strong> profil lengkap (jenis kelamin, tempat lahir, email, status pernikahan, pendidikan
                    terakhir).</p>
            </div>
            <div>
                <p class="font-semibold text-slate-800">2. Simpatisan → Jemaat Tetap</p>
                <p class="mt-1">Aktif, sudah menjadi simpatisan minimal {{ $rules['simpatisanAge'] }} hari, dan minimal
                    {{ $rules['simpatisanSessions'] }} tanggal hadir berbeda dalam {{ $rules['simpatisanWindow'] }} hari terakhir.</p>
            </div>
            <div>
                <p class="font-semibold text-slate-800">3. Rekomendasi kunjungan</p>
                <p class="mt-1">Minimal {{ $rules['absences'] }} catatan tidak hadir (Absent) dalam {{ $rules['absenceWindow'] }} hari
                    terakhir. Ini hanya saran, status tidak diubah.</p>
            </div>
            <p class="text-xs text-slate-500 md:col-span-3">Pemeriksaan berjalan otomatis setiap hari pukul 02.00. Tidak ada persetujuan
                manual: begitu syarat terpenuhi, status langsung dinaikkan. Pendatang yang datanya belum lengkap tertahan sampai datanya
                dilengkapi. Status tidak pernah diturunkan otomatis.</p>
        </div>
    </details>

    @if ($pending->isNotEmpty())
        <section class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Tertahan karena data belum lengkap</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Kehadiran sudah cukup, tetapi data profil belum lengkap. Lengkapi datanya, lalu
                        mereka akan naik pada pemeriksaan berikutnya.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Tanggal hadir</th>
                            <th>Data yang belum diisi</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pending as $row)
                            <tr wire:key="pending-{{ $row['newcomer']->id }}">
                                <td class="font-medium text-slate-900">{{ $row['newcomer']->nama_lengkap }}</td>
                                <td class="tabular-nums">{{ $row['present_sessions'] }} dari min. {{ $rules['newcomerSessions'] }}</td>
                                <td>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($row['missing'] as $field)
                                            <x-badge tone="pending">{{ $field }}</x-badge>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    @if ($canEditNewcomer)
                                        <a href="{{ route('new-commers.edit', $row['newcomer']->id) }}" class="row-action">
                                            <x-icon name="pencil" class="size-3.5" />
                                            Lengkapi
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Riwayat kenaikan otomatis</h2>
                <p class="mt-0.5 text-sm text-slate-500">Jemaat yang statusnya dinaikkan oleh sistem, terbaru di atas.</p>
            </div>
            <select wire:model.live="filter" aria-label="Saring jenis kenaikan" class="search-input max-w-56">
                <option value="">Semua kenaikan</option>
                <option value="Simpatisan">Pendatang → Simpatisan</option>
                <option value="Jemaat Tetap">Simpatisan → Jemaat Tetap</option>
            </select>
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama</th>
                        <th>Perubahan</th>
                        <th>Alasan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($progressions as $record)
                        <tr wire:key="progression-{{ $record->id }}">
                            <td class="whitespace-nowrap tabular-nums">
                                {{ $record->promoted_at->locale('id')->translatedFormat('d M Y, H:i') }}</td>
                            <td class="font-medium text-slate-900">{{ $record->nama }}</td>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">
                                    <x-badge tone="inactive">{{ $record->from_status }}</x-badge>
                                    <x-icon name="chevron-right" class="size-3.5 text-slate-400" />
                                    <x-badge :tone="$record->to_status === 'Jemaat Tetap' ? 'active' : 'brand'">{{ $record->to_status }}</x-badge>
                                </span>
                            </td>
                            <td class="min-w-64 text-slate-600">{{ $record->reason }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if ($record->anggota_id && $canEditMember)
                                    <a href="{{ route('anggotas.edit', $record->anggota_id) }}" class="row-action">
                                        <x-icon name="eye" class="size-3.5" />
                                        Lihat jemaat
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada kenaikan status otomatis yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($progressions->hasPages())
            <div class="card-footer">{{ $progressions->links() }}</div>
        @endif
    </section>

    @if ($incompleteMembers->isNotEmpty())
        <section class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Sudah naik, data perlu dilengkapi</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Status jemaat ini sudah sah, tetapi masih ada data yang kosong untuk keperluan
                        administrasi.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Status sekarang</th>
                            <th>Data yang kosong</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($incompleteMembers as $row)
                            <tr wire:key="incomplete-{{ $row['anggota']->id }}">
                                <td class="font-medium text-slate-900">{{ $row['anggota']->nama }}</td>
                                <td><x-badge :tone="$row['anggota']->stat_anggota === 'Jemaat Tetap' ? 'active' : 'brand'">{{ $row['anggota']->stat_anggota }}</x-badge></td>
                                <td>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($row['missing'] as $field)
                                            <x-badge tone="pending">{{ $field }}</x-badge>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    @if ($canEditMember)
                                        <a href="{{ route('anggotas.edit', $row['anggota']->id) }}" class="row-action">
                                            <x-icon name="pencil" class="size-3.5" />
                                            Lengkapi
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($visits !== null)
        <section class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Rekomendasi kunjungan</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Jemaat dengan minimal {{ $rules['absences'] }} catatan tidak hadir dalam
                        {{ $rules['absenceWindow'] }} hari terakhir (maksimal 10 teratas).</p>
                </div>
                <a href="{{ route('jadwal-aj.create') }}" class="btn-secondary btn-sm">
                    <x-icon name="calendar" class="size-4" />
                    Buat jadwal kunjungan
                </a>
            </div>
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Jumlah tidak hadir</th>
                            <th>Terakhir tidak hadir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($visits as $visit)
                            <tr>
                                <td class="font-medium text-slate-900">{{ $visit['name'] }}</td>
                                <td class="tabular-nums">{{ $visit['absences'] }}×</td>
                                <td>{{ $visit['last_absence'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="table-empty">Saat ini tidak ada jemaat yang perlu dikunjungi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</section>
