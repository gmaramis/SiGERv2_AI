<section class="page max-w-2xl">
    <a href="{{ url('/admin/event-schedules') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $scheduleId ? 'Edit Jadwal Kegiatan' : 'Jadwal Kegiatan Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div class="sm:col-span-2">
            <label for="event_id" class="form-label">Kegiatan</label>
            <select id="event_id" wire:model="event_id" required class="form-control">
                <option value="">Pilih kegiatan</option>
                @foreach ($events as $event)
                    <option value="{{ $event->id }}">{{ $event->event_title }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label for="name" class="form-label">Sesi</label>
            <input id="name" wire:model="name" required maxlength="255" class="form-control">
        </div>
        <div>
            <label for="schedule_start" class="form-label">Mulai</label>
            <input id="schedule_start" type="time" wire:model="schedule_start" class="form-control">
        </div>
        <div>
            <label for="schedule_end" class="form-label">Selesai</label>
            <input id="schedule_end" type="time" wire:model="schedule_end" class="form-control">
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/event-schedules') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
