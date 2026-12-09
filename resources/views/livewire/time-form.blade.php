<section class="page max-w-xl">
    <a href="{{ url('/admin/times') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $timeId ? 'Edit TIME' : 'TIME Baru' }}</h1>
    <form wire:submit="save" class="form-card space-y-5">
        <div>
            <label for="nama_time" class="form-label">Nama TIME</label>
            <input id="nama_time" type="text" wire:model="nama_time" required maxlength="255" class="form-control">
            @error('nama_time')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-actions">
            <a href="{{ url('/admin/times') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
