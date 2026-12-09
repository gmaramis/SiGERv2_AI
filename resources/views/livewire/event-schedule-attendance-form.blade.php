<section class="page max-w-3xl">
    <a href="{{ url('/admin/event-schedule-attendances') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $recordId ? 'Edit Absen Kegiatan' : 'Absen Kegiatan Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label class="form-label">Tanggal</label>
            <input type="date" wire:model="attendance_date" class="form-control">
        </div>
        <div>
            <label class="form-label">Waktu</label>
            <input type="time" wire:model="attendance_time" class="form-control">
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
        <div>
            <label class="form-label">Sesi</label>
            <select wire:model="event_schedule_id" required class="form-control">
                <option value="">Pilih sesi</option>
                @foreach ($schedules as $schedule)
                    <option value="{{ $schedule->id }}">{{ $schedule->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="form-label">Peserta</label>
            <select wire:model="event_registration_id" required class="form-control">
                <option value="">Pilih peserta</option>
                @foreach ($registrations as $registration)
                    <option value="{{ $registration->id }}">{{ $registration->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/event-schedule-attendances') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
