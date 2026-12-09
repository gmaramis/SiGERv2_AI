<section class="page max-w-3xl">
    <a href="{{ url('/admin/pernikahans') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $pernikahanId ? 'Edit Pernikahan' : 'Pernikahan Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label class="form-label">No. KK</label>
            <input wire:model="no_kk" required class="form-control">
        </div>
        <div>
            <label class="form-label">Tanggal pernikahan</label>
            <input type="date" wire:model="tgl_nikah" required class="form-control">
        </div>
        <div>
            <label class="form-label">Nama keluarga</label>
            <input wire:model="nm_keluarga" required class="form-control">
        </div>
        <div>
            <label class="form-label">Suami</label>
            <select wire:model="id_anggota" required class="form-control">
                <option value="">Pilih suami</option>
                @foreach ($anggotas as $anggota)
                    <option value="{{ $anggota->id }}">{{ $anggota->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Istri</label>
            <input wire:model="nm_pasangan" required class="form-control">
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/pernikahans') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
