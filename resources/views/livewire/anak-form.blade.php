<section class="page max-w-4xl" aria-labelledby="anak-form-heading">
    <a href="{{ url('/admin/anaks') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <div>
        <h1 id="anak-form-heading" class="page-title">{{ $anakId ? 'Edit Anak' : 'Anak Baru' }}</h1>
        <p class="page-subtitle">Lengkapi data anak dalam keluarga.</p>
    </div>
    <form wire:submit="save" class="form-card space-y-5">
        <div>
            <label for="id_pernikahan" class="form-label">Keluarga</label>
            <select id="id_pernikahan" wire:model="id_pernikahan" required class="form-control">
                <option value="">Pilih keluarga</option>
                @foreach ($pernikahans as $pernikahan)
                    <option value="{{ $pernikahan->id }}">{{ $pernikahan->nm_keluarga }}</option>
                @endforeach
            </select>
            @error('id_pernikahan')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach (range(1, 6) as $number)
                @php($field = 'nama_anak' . $number)<div>
                    <label for="{{ $field }}" class="form-label">Anak {{ ['I', 'II', 'III', 'IV', 'V', 'VI'][$number - 1] }}</label>
                    <input id="{{ $field }}" wire:model="{{ $field }}" maxlength="255" class="form-control">
                    @error($field)
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>
        <div class="form-actions">
            <a href="{{ url('/admin/anaks') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
