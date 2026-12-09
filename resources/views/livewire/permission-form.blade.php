<section class="page max-w-xl">
    <a href="{{ url('/admin/permissions') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $permissionId ? 'Edit Permission' : 'Permission Baru' }}</h1>
    <form wire:submit="save" class="form-card space-y-5">
        <div>
            <label class="form-label">Nama</label>
            <input wire:model="name" required class="form-control">
        </div>
        <div>
            <label class="form-label">Guard</label>
            <input wire:model="guard_name" required class="form-control">
        </div>
        <div class="form-actions">
            <a href="{{ url('/admin/permissions') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
