<section class="page max-w-2xl">
    <a href="{{ url('/admin/anggota-kelas') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">Anggota Kelas</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label class="form-label">Anggota</label>
            <select wire:model="id_anggota" required class="form-control">
                <option value="">Pilih anggota</option>
                @foreach ($anggotas as $anggota)
                    <option value="{{ $anggota->id }}">{{ $anggota->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Kelas</label>
            <select wire:model="id_kelas" required class="form-control">
                <option value="">Pilih kelas</option>
                @foreach ($kelass as $kelas)
                    <option value="{{ $kelas->id }}">{{ $kelas->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/anggota-kelas') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
