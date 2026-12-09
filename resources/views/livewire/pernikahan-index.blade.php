<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Pernikahan</h1>
            <p class="page-subtitle">Kelola data keluarga jemaat.</p>
        </div>
        <a href="{{ url('/admin/pernikahans/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Pernikahan Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nomor KK, keluarga, atau pasangan"
                aria-label="Cari pernikahan" class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. KK</th>
                        <th>Keluarga</th>
                        <th>Suami</th>
                        <th>Istri</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pernikahans as $record)
                        <tr>
                            <td>{{ $record->tgl_nikah }}</td>
                            <td>{{ $record->no_kk }}</td>
                            <td>{{ $record->nm_keluarga }}</td>
                            <td>{{ $record->anggota?->nama ?? '-' }}</td>
                            <td>{{ $record->nm_pasangan }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/pernikahans/' . $record->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Hapus data pernikahan ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="table-empty">Belum ada data pernikahan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $pernikahans->links() }}</div>
    </section>
</section>
