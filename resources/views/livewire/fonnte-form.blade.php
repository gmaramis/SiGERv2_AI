<section class="page max-w-3xl">
    <a href="{{ url('/admin/fonntes') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $fonnteId ? 'Edit Fonnte' : 'Pesan Fonnte Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        @foreach ([
            ['device', 'Device'],
            ['target', 'Target'],
            ['stateid', 'State ID'],
            ['status', 'Status'],
            ['state', 'State'],
        ] as [$field, $label])
            <div>
                <label class="form-label">{{ $label }}</label>
                <input wire:model="{{ $field }}" class="form-control">
            </div>
        @endforeach
        <div class="sm:col-span-2">
            <label class="form-label">Pesan</label>
            <textarea wire:model="message" required rows="4" class="form-control"></textarea>
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/fonntes') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
