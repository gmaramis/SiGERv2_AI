<section class="page max-w-3xl">
    <a href="{{ url('/admin/users') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $userId ? 'Edit User' : 'User Baru' }}</h1>
    @if ($formError)
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert" aria-live="assertive">
            <p class="font-semibold">Data belum berhasil disimpan.</p>
            <p class="mt-1">{{ $formError }}</p>
        </div>
    @endif
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label for="name" class="form-label">Nama</label>
            <input id="name" wire:model="name" required class="form-control">
            @error('name')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" type="email" wire:model="email" required class="form-control">
            @error('email')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        @if (!$userId)
            <div>
                <label for="password" class="form-label">Password</label>
                <input id="password" type="password" wire:model="password" required class="form-control">
                @error('password')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        @else
            <div>
                <label for="new_password" class="form-label">Password baru</label>
                <input id="new_password" type="password" wire:model="new_password" class="form-control">
                @error('new_password')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="new_password_confirmation" class="form-label">Konfirmasi password baru</label>
                <input id="new_password_confirmation" type="password" wire:model="new_password_confirmation" class="form-control">
            </div>
        @endif
        <div>
            <span class="form-label">Role</span>
            <div class="mt-2 space-y-2">
                @foreach ($roleOptions as $role)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="roles" value="{{ $role->id }}">{{ $role->name }}
                    </label>
                @endforeach
            </div>
            @error('roles')
                <p class="form-error">{{ $message }}</p>
            @enderror
            @error('roles.*')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <span class="form-label">TIME</span>
            <div class="mt-2 space-y-2">
                @foreach ($timeOptions as $time)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="times" value="{{ $time->id }}">{{ $time->nama_time }}
                    </label>
                @endforeach
            </div>
            @error('times')
                <p class="form-error">{{ $message }}</p>
            @enderror
            @error('times.*')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/users') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
