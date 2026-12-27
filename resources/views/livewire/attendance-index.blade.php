<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">{{ $labels['title'] }}</h1>
            <p class="page-subtitle">{{ $labels['subtitle'] }}</p>
        </div>
        @can('create', $recordModel)
            <a href="{{ route($labels['route'].'.create') }}" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                {{ $labels['button'] }}
            </a>
        @endcan
    </div>

    <section class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3" aria-label="Filter absensi">
        <div>
            <label for="filter-date" class="form-label">Tanggal</label>
            <div class="flex gap-2">
                <input id="filter-date" type="date" wire:model.live="tanggal" class="form-control min-w-0">
                @if ($tanggal !== '')
                    <button type="button" wire:click="showAllDates" class="btn-secondary">Semua</button>
                @endif
            </div>
        </div>
        <div>
            <label for="filter-type" class="form-label">Jenis ibadah</label>
            <select id="filter-type" wire:model.live="jenis" class="form-control">
                <option value="">Semua jenis</option>
                @foreach ($types as $id => $name)
                    <option value="{{ $id }}" wire:key="type-{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filter-name" class="form-label">Nama {{ strtolower($labels['person']) }}</label>
            <input id="filter-name" type="search" autocomplete="off" wire:model.live.debounce.300ms="search"
                placeholder="Nama depan atau belakang" class="search-input sm:max-w-none">
        </div>
    </section>

    <section class="card overflow-hidden">
        <div class="card-header items-center">
            <h2 class="section-title">{{ $dateLabel }}</h2>
            <p class="flex flex-wrap gap-x-6 text-sm text-slate-600">
                <span><strong class="text-lg tabular-nums text-emerald-700">{{ number_format($presentTotal, 0, ',', '.') }}</strong> hadir</span>
                <span><strong class="text-lg tabular-nums text-rose-600">{{ number_format($absentTotal, 0, ',', '.') }}</strong> tidak hadir</span>
            </p>
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th scope="col">{{ $labels['person'] }}</th>
                        <th scope="col">Jenis</th>
                        @if ($tanggal === '')
                            <th scope="col">Tanggal</th>
                        @endif
                        <th scope="col">Waktu</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $record)
                        <tr wire:key="attendance-{{ $record->id }}">
                            <td>{{ $record->anggota?->{$record->anggota->kolomNama()} ?? '-' }}</td>
                            <td>{{ $record->attendance_type?->name ?? '-' }}</td>
                            @if ($tanggal === '')
                                <td class="whitespace-nowrap">
                                    {{ $record->attendance_date ? \Illuminate\Support\Carbon::parse($record->attendance_date)->locale('id')->translatedFormat('D, j M Y') : '-' }}
                                </td>
                            @endif
                            <td class="tabular-nums">{{ $record->attendance_time ? str_replace(':', '.', substr($record->attendance_time, 0, 5)) : '-' }}</td>
                            <td>
                                <x-badge :tone="$record->status === 'Present' ? 'active' : ($record->status === 'Absent' ? 'danger' : 'inactive')">{{ ['Present' => 'Hadir', 'Absent' => 'Tidak hadir'][$record->status] ?? ($record->status ?: '-') }}</x-badge>
                            </td>
                            <td class="whitespace-nowrap text-right">
                                @can('update', $record)
                                    <button type="button" wire:click="toggleStatus({{ $record->id }})" class="row-action">
                                        <x-icon name="refresh" class="size-3.5" />
                                        Ubah status
                                    </button>
                                    <a href="{{ route($labels['route'].'.edit', $record) }}" class="row-action ml-1">
                                        <x-icon name="pencil" class="size-3.5" />
                                        Edit
                                    </a>
                                @endcan
                                @can('delete', $record)
                                    <button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Hapus absensi ini?"
                                        class="row-action-danger ml-1">
                                        <x-icon name="trash" class="size-3.5" />
                                        Hapus
                                    </button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="table-empty">Tidak ada absensi yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $attendances->links() }}</div>
    </section>
</section>
