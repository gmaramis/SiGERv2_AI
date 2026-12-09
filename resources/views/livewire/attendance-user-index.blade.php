<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Absensi Staff</h1>
            <p class="page-subtitle">Kelola laporan kehadiran staff.</p>
        </div>
        <a href="{{ url('/admin/attendance-users/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Absensi Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari staff atau jenis absen" class="search-input"
                aria-label="Cari absensi staff">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $record)
                        <tr>
                            <td>{{ $record->user?->name ?? '-' }}</td>
                            <td>{{ $record->attendance_type?->name ?? '-' }}</td>
                            <td>{{ $record->attendance_date }}</td>
                            <td>{{ $record->attendance_time }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/attendance-users/' . $record->id . '/edit') }}" class="row-action">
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
                            <td colspan="5" class="table-empty">Belum ada data absensi staff.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $attendances->links() }}</div>
    </section>
</section>
