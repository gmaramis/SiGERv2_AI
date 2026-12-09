<section class="page" aria-labelledby="bidang-heading">
    <div class="page-head">
        <div>
            <h1 id="bidang-heading" class="page-title">Bidang</h1>
            <p class="page-subtitle">Kelola bidang pelayanan.</p>
        </div>
        <a href="{{ url('/admin/bidangs/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Bidang Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <label for="bidang-search" class="sr-only">Cari bidang</label>
            <input id="bidang-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari bidang" class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bidangs as $bidang)
                        <tr>
                            <td class="px-4 py-3 text-slate-800">{{ $bidang->nama }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/bidangs/' . $bidang->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $bidang->id }})" wire:confirm="Hapus bidang ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="table-empty">Belum ada bidang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $bidangs->links() }}</div>
    </section>
</section>
