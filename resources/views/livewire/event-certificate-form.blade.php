<section class="page max-w-2xl">
    <a href="{{ url('/admin/event-certificates') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $certificateId ? 'Edit Sertifikat' : 'Sertifikat Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label class="form-label">Nomor</label>
            <input wire:model="nomor" required class="form-control">
        </div>
        <div>
            <label class="form-label">Kegiatan</label>
            <select wire:model.live="event_id" required class="form-control">
                <option value="">Pilih kegiatan</option>
                @foreach ($events as $event)
                    <option value="{{ $event->id }}">{{ $event->event_title }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="form-label">Registrasi peserta</label>
            <select wire:model="event_registration_id" required class="form-control">
                <option value="">Pilih peserta</option>
                @foreach ($registrations as $registration)
                    <option value="{{ $registration->id }}">{{ $registration->name }}</option>
                @endforeach
            </select>
            @error('event_registration_id')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/event-certificates') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
