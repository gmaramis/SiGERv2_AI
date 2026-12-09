<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">TIME</h1>
            <p class="page-subtitle">Kelola kelompok TIME.</p>
        </div>
        <a href="{{ url('/admin/times/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            TIME Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari TIME" aria-label="Cari TIME"
                class="search-input">
        </div>
        <table class="table-base">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($times as $time)
                    <tr>
                        <td>{{ $time->nama_time }}</td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ url('/admin/times/' . $time->id . '/edit') }}" class="row-action">
                                <x-icon name="pencil" class="size-3.5" />
                                Edit
                            </a>
                            <button type="button" wire:click="delete({{ $time->id }})" wire:confirm="Hapus TIME ini?"
                                class="row-action-danger ml-1">
                                <x-icon name="trash" class="size-3.5" />
                                Hapus
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="table-empty">Belum ada TIME.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="card-footer">{{ $times->links() }}</div>
    </section>
</section>
