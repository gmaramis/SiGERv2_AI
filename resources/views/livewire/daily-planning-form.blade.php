<section class="page max-w-2xl">
    <a href="{{ url('/admin/daily-plannings') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $planningId ? 'Edit Rencana Harian' : 'Rencana Harian Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label for="plan_date" class="form-label">Mulai tanggal</label>
            <input id="plan_date" type="date" wire:model="plan_date" required class="form-control">
            @error('plan_date')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="plan_end" class="form-label">Sampai tanggal</label>
            <input id="plan_end" type="date" wire:model="plan_end" required class="form-control">
            @error('plan_end')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/daily-plannings') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
