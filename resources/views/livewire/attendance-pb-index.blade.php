<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Absensi Pendatang Baru</h1>
            <p class="page-subtitle">Kelola laporan kehadiran pendatang baru.</p>
        </div>
        <a href="{{ url('/admin/attendance-pb/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Absensi Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari pendatang atau jenis absen"
                aria-label="Cari absensi PB" class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Pendatang Baru</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $record)
                        <tr>
                            <td>{{ $record->newcomers?->nama_lengkap ?? '-' }}</td>
                            <td>{{ $record->attendance_type?->name ?? '-' }}</td>
                            <td>{{ $record->attendance_date }}</td>
                            <td>{{ $record->attendance_time }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/attendance-pb/' . $record->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Hapus absensi ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $attendances->links() }}</div>
    </section>
</section>
