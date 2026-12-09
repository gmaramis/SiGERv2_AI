<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Laporan Kunjungan Jemaat</h1>
            <p class="page-subtitle">Kelola realisasi kunjungan jemaat.</p>
        </div>
        <a href="{{ url('/admin/laporan-ajs/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Laporan Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari anggota atau pelayan"
                aria-label="Cari laporan jemaat" class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Jadwal</th>
                        <th>Realisasi</th>
                        <th>Anggota</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($laporans as $record)
                        <tr>
                            <td>{{ $record->jadwal?->no_jadwal ?? '-' }}</td>
                            <td>{{ $record->jadwal?->tgl_kunjungan ?? '-' }}</td>
                            <td>{{ $record->tgl_kunjungan }}</td>
                            <td>{{ $record->anggota?->nama ?? '-' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/laporan-ajs/' . $record->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Hapus laporan ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada laporan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $laporans->links() }}</div>
    </section>
</section>
