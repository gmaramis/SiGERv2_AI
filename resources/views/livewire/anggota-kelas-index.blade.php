<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Anggota Kelas</h1>
            <p class="page-subtitle">Kelola penempatan anggota dalam kelas.</p>
        </div>
        <a href="{{ url('/admin/anggota-kelas/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Tambahkan
        </a>
    </div>

    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari anggota atau kelas"
                aria-label="Cari anggota kelas" class="search-input">
        </div>

        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Anggota</th>
                        <th>Kelas</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        <tr>
                            <td>{{ $record->anggota?->nama ?? '-' }}</td>
                            <td>{{ $record->kelas?->nama ?? '-' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/anggota-kelas/' . $record->id_anggota . '/' . $record->id_kelas . '/edit') }}"
                                    class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $record->id_anggota }}, {{ $record->id_kelas }})"
                                    wire:confirm="Hapus relasi ini?" class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="table-empty">Belum ada relasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer">{{ $records->links() }}</div>
    </section>
</section>
