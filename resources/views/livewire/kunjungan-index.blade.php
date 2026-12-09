<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Pendatang Baru</h1>
            <p class="page-subtitle">Kelola realisasi kunjungan pendatang baru.</p>
        </div>
        <a href="{{ url('/admin/kunjungans/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Kunjungan Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari pelayan, laporan, atau ID"
                aria-label="Cari kunjungan" class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>ID PB</th>
                        <th>Pelayan</th>
                        <th>Laporan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kunjungans as $record)
                        <tr>
                            <td>{{ $record->tgl_kunjungan }}</td>
                            <td>{{ $record->id_pb }}</td>
                            <td>{{ $record->nm_pelayan }}</td>
                            <td>{{ $record->laporan }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/kunjungans/' . $record->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Hapus kunjungan ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada kunjungan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $kunjungans->links() }}</div>
    </section>
</section>
