<section class="page max-w-xl">
    <a href="{{ url('/admin/bidangs') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <div>
        <h1 class="page-title">{{ $bidangId ? 'Edit Bidang' : 'Bidang Baru' }}</h1>
        <p class="page-subtitle">Masukkan nama bidang pelayanan.</p>
    </div>
    <form wire:submit="save" class="form-card space-y-5">
        <div>
            <label for="nama" class="form-label">Nama</label>
            <input id="nama" type="text" wire:model="nama" required maxlength="255" class="form-control">
            @error('nama')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-actions">
            <a href="{{ url('/admin/bidangs') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
