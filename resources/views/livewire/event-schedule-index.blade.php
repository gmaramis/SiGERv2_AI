<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Jadwal Kegiatan</h1>
            <p class="page-subtitle">Kelola sesi dalam setiap kegiatan.</p>
        </div>
        <a href="{{ url('/admin/event-schedules/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Jadwal Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari kegiatan atau sesi" aria-label="Cari jadwal"
                class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Kegiatan</th>
                        <th>Sesi</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schedules as $schedule)
                        <tr>
                            <td>{{ $schedule->event?->event_title ?? '-' }}</td>
                            <td>{{ $schedule->name }}</td>
                            <td>{{ $schedule->schedule_start ?: '-' }}</td>
                            <td>{{ $schedule->schedule_end ?: '-' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/event-schedules/' . $schedule->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $schedule->id }})" wire:confirm="Hapus jadwal ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada jadwal kegiatan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $schedules->links() }}</div>
    </section>
</section>
