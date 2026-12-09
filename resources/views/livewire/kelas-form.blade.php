<section class="page max-w-xl">
    <a href="{{ url('/admin/kelass') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <div>
        <h1 class="page-title">{{ $kelasId ? 'Edit Kelas' : 'Kelas Baru' }}</h1>
        <p class="page-subtitle">Masukkan nama dan slug kelas.</p>
    </div>
    <form wire:submit="save" class="form-card space-y-5">
        <div>
            <label for="nama" class="form-label">Nama</label>
            <input id="nama" type="text" wire:model.live="nama" required maxlength="255" class="form-control">
            @error('nama')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="slug" class="form-label">Slug</label>
            <input id="slug" type="text" wire:model="slug" required maxlength="255" class="form-control">
            @error('slug')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-actions">
            <a href="{{ url('/admin/kelass') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
