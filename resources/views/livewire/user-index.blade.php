<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Users</h1>
            <p class="page-subtitle">Kelola akun dan akses pengguna.</p>
        </div>
        <a href="{{ url('/admin/users/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            User Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau email" aria-label="Cari user"
                class="search-input">
        </div>
        @error('delete')
            <p class="alert-error m-4">{{ $message }}</p>
        @enderror
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>TIME</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->roles->pluck('name')->join(', ') ?: '-' }}</td>
                            <td>{{ $user->times->pluck('nama_time')->join(', ') ?: '-' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/users/' . $user->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $user->id }})" wire:confirm="Hapus user ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada user.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $users->links() }}</div>
    </section>
</section>
