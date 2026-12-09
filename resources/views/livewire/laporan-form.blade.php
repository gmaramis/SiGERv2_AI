<section class="page max-w-3xl">
    <a href="{{ url('/admin/laporans') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $laporanId ? 'Edit Laporan PB' : 'Laporan PB Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label class="form-label">Jadwal</label>
            <select wire:model="id_jadwal" required class="form-control">
                <option value="">Pilih jadwal</option>
                @foreach ($jadwals as $jadwal)
                    <option value="{{ $jadwal->id }}">{{ $jadwal->no_jadwal }} - {{ $jadwal->pendatang_baru?->nama_lengkap }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Pendatang baru</label>
            <input type="number" wire:model="id_pb" required class="form-control">
        </div>
        <div>
            <label class="form-label">Tanggal realisasi</label>
            <input type="date" wire:model="tgl_kunjungan" required class="form-control">
        </div>
        <div>
            <label class="form-label">Pelayan</label>
            <input wire:model="nm_pelayan" required class="form-control">
        </div>
        <div class="sm:col-span-2">
            <label class="form-label">Laporan</label>
            <textarea wire:model="laporan" rows="5" class="form-control"></textarea>
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/laporans') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
