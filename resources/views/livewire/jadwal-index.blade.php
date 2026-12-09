<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Jadwal Kunjungan PB</h1>
            <p class="page-subtitle">Penjadwalan kunjungan pendatang baru.</p>
        </div>
        <a href="{{ url('/admin/jadwals/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Jadwal Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari jadwal, pendatang, atau pelayan"
                aria-label="Cari jadwal PB" class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Rencana</th>
                        <th>Pendatang</th>
                        <th>Pelayan</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jadwals as $record)
                        <tr>
                            <td>{{ $record->tgl_kunjungan }}</td>
                            <td>{{ $record->pendatang_baru?->nama_lengkap ?? '-' }}</td>
                            <td>{{ $record->nm_pelayan }}</td>
                            <td>{{ ['0' => 'Draft/Belum Terlaksana', '1' => 'Terlaksana', '2' => 'Gagal'][$record->status] ?? '-' }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if ((string) $record->status === '0')
                                    <a href="{{ url('/admin/jadwals/' . $record->id . '/edit') }}" class="row-action">
                                        <x-icon name="pencil" class="size-3.5" />
                                        Edit
                                    </a>
                                @endif
                                <button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Hapus jadwal ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada jadwal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $jadwals->links() }}</div>
    </section>
</section>
