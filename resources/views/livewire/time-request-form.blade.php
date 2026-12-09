<section class="page max-w-2xl">
    <a href="{{ url('/admin/time-requests') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">TIME Request Baru</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label for="id_anggota" class="form-label">Jemaat</label>
            <select id="id_anggota" wire:model="id_anggota" required class="form-control">
                <option value="">Pilih jemaat</option>
                @foreach ($anggotas as $anggota)
                    <option value="{{ $anggota->id }}">{{ $anggota->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="id_time" class="form-label">TIME</label>
            <select id="id_time" wire:model="id_time" required class="form-control">
                <option value="">Pilih TIME</option>
                @foreach ($times as $time)
                    <option value="{{ $time->id }}">{{ $time->nama_time }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/time-requests') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
