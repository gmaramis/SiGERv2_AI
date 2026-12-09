<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Pendatang Baru</h1>
            <p class="page-subtitle">Kelola data pendatang baru dan lihat riwayat yang sudah menjadi Simpatisan.</p>
        </div>
        <a href="{{ url('/admin/new-commers/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Data Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau telepon"
                aria-label="Cari pendatang baru" class="search-input">
        </div>
        @error('delete')
            <p class="alert-error m-4">{{ $message }}</p>
        @enderror
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Tanggal datang</th>
                        <th>Telepon</th>
                        <th>Dilayani</th>
                        <th>Tahap</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($newcommers as $record)
                        <tr>
                            <td>{{ $record->nama_lengkap }}</td>
                            <td>{{ $record->tgl_datang }}</td>
                            <td>{{ $record->no_telp }}</td>
                            <td>{{ $record->is_layani ? 'Ya' : 'Tidak' }}</td>
                            <td>{{ $record->converted_anggota_id ? 'Sudah menjadi Simpatisan' : 'Pendatang Baru' }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if (!$record->converted_anggota_id)
                                    <a href="{{ url('/admin/new-commers/' . $record->id . '/edit') }}" class="row-action">
                                        <x-icon name="pencil" class="size-3.5" />
                                        Edit
                                    </a>
                                    <button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Hapus data ini?"
                                        class="row-action-danger ml-1">
                                        <x-icon name="trash" class="size-3.5" />
                                        Hapus
                                    </button>
                                @else
                                    <span class="text-xs text-slate-500">Riwayat dipertahankan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="table-empty">Belum ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $newcommers->links() }}</div>
    </section>
</section>
