<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Kegiatan</h1>
            <p class="page-subtitle">Kelola kegiatan gereja.</p>
        </div>
        <a href="{{ url('/admin/events/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Kegiatan Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari kegiatan atau lokasi" aria-label="Cari kegiatan"
                class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Kegiatan</th>
                        <th>Tanggal</th>
                        <th>Lokasi</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                        <tr>
                            <td>{{ $event->event_title }}</td>
                            <td>{{ $event->event_date }}</td>
                            <td>{{ $event->event_location }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/events/' . $event->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <a href="{{ url('/admin/setting-card?id=' . $event->id) }}" target="_blank" class="row-action ml-1">Atur kartu
                                </a>
                                <button type="button" wire:click="delete({{ $event->id }})" wire:confirm="Hapus kegiatan ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="table-empty">Belum ada kegiatan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $events->links() }}</div>
    </section>
</section>
