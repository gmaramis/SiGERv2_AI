<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Absen Kegiatan</h1>
            <p class="page-subtitle">Kelola absensi peserta per sesi kegiatan.</p>
        </div>
        <a href="{{ url('/admin/event-schedule-attendances/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Absen Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari sesi atau peserta"
                aria-label="Cari absen kegiatan" class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Kegiatan</th>
                        <th>Sesi</th>
                        <th>Peserta</th>
                        <th>Tanggal</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        <tr>
                            <td>{{ $record->event_schedule?->event?->event_title ?? '-' }}</td>
                            <td>{{ $record->event_schedule?->name ?? '-' }}</td>
                            <td>{{ $record->event_registration?->name ?? '-' }}</td>
                            <td>{{ $record->attendance_date }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/event-schedule-attendances/' . $record->id . '/edit') }}" class="row-action">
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
                            <td colspan="5" class="table-empty">Belum ada absensi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $records->links() }}</div>
    </section>
</section>
