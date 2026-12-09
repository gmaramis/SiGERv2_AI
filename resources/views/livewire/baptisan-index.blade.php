<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Surat Baptisan</h1>
            <p class="page-subtitle">Kelola dokumen baptisan.</p>
        </div>
        <a href="{{ url('/admin/baptisans/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Surat Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nomor surat atau nama"
                aria-label="Cari surat baptisan" class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Nama</th>
                        <th>Tanggal baptis</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($baptisans as $record)
                        <tr>
                            <td>{{ $record->no_suratb }}</td>
                            <td>{{ $record->nama }}</td>
                            <td>{{ $record->tgl_baptis }}</td>
                            <td class="whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2"><x-button href="{{ url('/cetak/baptisan/' . $record->id) }}"
                                        size="sm" variant="primary">Cetak</x-button><x-button
                                        href="{{ url('/admin/baptisans/' . $record->id . '/edit') }}" size="sm"
                                        variant="secondary">Edit</x-button><x-button type="button" wire:click="delete({{ $record->id }})"
                                        wire:confirm="Hapus surat ini?" size="sm" variant="danger">Hapus</x-button></div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="table-empty">Belum ada surat baptisan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $baptisans->links() }}</div>
    </section>
</section>
