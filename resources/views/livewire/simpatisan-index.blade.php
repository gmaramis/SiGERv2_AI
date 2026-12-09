<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Simpatisan</h1>
            <p class="page-subtitle">Kelola data simpatisan.</p>
        </div>
        <a href="{{ url('/admin/simpatisans/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Simpatisan Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau email" aria-label="Cari simpatisan"
                class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Jenis kelamin</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($simpatisans as $record)
                        <tr>
                            <td>{{ $record->nama }}</td>
                            <td>{{ $record->jk }}</td>
                            <td>{{ $record->email }}</td>
                            <td>{{ $record->st_aktif ? 'Aktif' : 'Tidak aktif' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/simpatisans/' . $record->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Hapus data ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $simpatisans->links() }}</div>
    </section>
</section>
