<section class="page" aria-labelledby="kelas-heading">
    <div class="page-head">
        <div>
            <h1 id="kelas-heading" class="page-title">Kelas</h1>
            <p class="page-subtitle">Kelola kelas jemaat.</p>
        </div>
        <a href="{{ url('/admin/kelass/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Kelas Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <label for="kelas-search" class="sr-only">Cari kelas</label>
            <input id="kelas-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari kelas" class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Slug</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kelass as $kelas)
                        <tr>
                            <td class="px-4 py-3 text-slate-800">{{ $kelas->nama }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $kelas->slug }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/kelass/' . $kelas->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $kelas->id }})" wire:confirm="Hapus kelas ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="table-empty">Belum ada kelas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $kelass->links() }}</div>
    </section>
</section>
