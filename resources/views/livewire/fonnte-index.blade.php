<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Fonnte</h1>
            <p class="page-subtitle">Riwayat notifikasi WhatsApp.</p>
        </div>
        <a href="{{ url('/admin/fonntes/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Pesan Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari target atau pesan" aria-label="Cari Fonnte"
                class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Target</th>
                        <th>Pesan</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        <tr>
                            <td>{{ $record->target }}</td>
                            <td class="max-w-xl px-4 py-3">{{ $record->message }}</td>
                            <td>{{ $record->status }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/fonntes/' . $record->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="table-empty">Belum ada pesan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $records->links() }}</div>
    </section>
</section>
