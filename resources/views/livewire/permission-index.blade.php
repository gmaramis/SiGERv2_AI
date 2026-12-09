<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Permission</h1>
            <p class="page-subtitle">Kelola permission aplikasi.</p>
        </div>
        <a href="{{ url('/admin/permissions/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Permission Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari permission" aria-label="Cari permission"
                class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Guard</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($permissions as $permission)
                        <tr>
                            <td>{{ $permission->name }}</td>
                            <td>{{ $permission->guard_name }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/permissions/' . $permission->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $permission->id }})" wire:confirm="Hapus permission ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="table-empty">Belum ada permission.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $permissions->links() }}</div>
    </section>
</section>
