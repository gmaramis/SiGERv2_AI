<section class="page max-w-2xl">
    <a href="{{ url('/admin/kunjungan-aj') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $kunjunganId ? 'Edit Kunjungan Jemaat' : 'Kunjungan Jemaat Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label for="tgl_kunjungan" class="form-label">Tanggal kunjungan</label>
            <input id="tgl_kunjungan" type="date" wire:model="tgl_kunjungan" required class="form-control">
        </div>
        <div>
            <label for="id_aj" class="form-label">ID jemaat</label>
            <input id="id_aj" type="number" wire:model="id_aj" required class="form-control">
        </div>
        <div>
            <label for="nm_pelayan" class="form-label">Nama pelayan</label>
            <input id="nm_pelayan" wire:model="nm_pelayan" required maxlength="255" class="form-control">
        </div>
        <div>
            <label for="laporan" class="form-label">Laporan</label>
            <input id="laporan" wire:model="laporan" required maxlength="255" class="form-control">
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/kunjungan-aj') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
