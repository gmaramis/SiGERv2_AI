<section class="page max-w-3xl">
    <a href="{{ url('/admin/jadwal-aj') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $jadwalId ? 'Edit Jadwal Jemaat' : 'Jadwal Jemaat Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label class="form-label">Nomor</label>
            <input wire:model="no_jadwal" required class="form-control">
        </div>
        <div>
            <label class="form-label">Anggota</label>
            <select wire:model="id_aj" required class="form-control">
                <option value="">Pilih anggota</option>
                @foreach ($anggotas as $anggota)
                    <option value="{{ $anggota->id }}">{{ $anggota->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Dari tanggal</label>
            <input type="date" wire:model="tgl_kunjungan" required class="form-control">
        </div>
        <div>
            <label class="form-label">Sampai tanggal</label>
            <input type="date" wire:model="tgl_kunjungan2" class="form-control">
        </div>
        <div class="sm:col-span-2">
            <label class="form-label">Pelayan</label>
            <input wire:model="nm_pelayan" required class="form-control">
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/jadwal-aj') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
