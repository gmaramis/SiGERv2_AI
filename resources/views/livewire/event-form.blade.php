<section class="page max-w-5xl">
    <a href="{{ url('/admin/events') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $eventId ? 'Edit Kegiatan' : 'Kegiatan Baru' }}</h1>
    <form wire:submit="save" enctype="multipart/form-data" class="form-card form-grid">
        <div>
            <label class="form-label">Kegiatan</label>
            <input wire:model="event_title" class="form-control">
        </div>
        <div>
            <label class="form-label">Lokasi</label>
            <input wire:model="event_location" class="form-control">
        </div>
        <div>
            <label class="form-label">Tanggal</label>
            <input type="date" wire:model="event_date" class="form-control">
        </div>
        <div>
            <label class="form-label">Waktu</label>
            <input type="time" wire:model="event_time" class="form-control">
        </div>
        <div>
            <label class="form-label">Mulai</label>
            <input type="date" wire:model="event_start" class="form-control">
        </div>
        <div>
            <label class="form-label">Selesai</label>
            <input type="date" wire:model="event_end" class="form-control">
        </div>
        <div class="sm:col-span-2">
            <label class="form-label">Deskripsi</label>
            <textarea wire:model="event_description" rows="3" class="form-control"></textarea>
        </div>
        @foreach ([
            ['photo', 'Foto kegiatan'],
            ['card_template', 'Template kartu'],
            ['certificate_template', 'Template sertifikat'],
        ] as [$field, $label])
            <div>
                <label class="form-label">{{ $label }}</label>
                <input type="file" wire:model="{{ $field }}" class="mt-1 block w-full text-sm">
            </div>
            @endforeach
            @foreach ([
                ['card_qrcode_size', 'Ukuran QR'],
                ['card_photo_size', 'Ukuran foto'],
                ['card_font_size', 'Ukuran font'],
                ['card_font_color', 'Warna font'],
            ] as [$field, $label])
                <div>
                    <label class="form-label">{{ $label }}</label>
                    <input wire:model="{{ $field }}" class="form-control">
                </div>
            @endforeach
            <div>
                <label class="form-label">Kategori</label>
                <select wire:model="category" class="form-control">
                    @foreach (['primary', 'info', 'success', 'danger'] as $option)
                        <option value="{{ $option }}">{{ ucfirst($option) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-actions sm:col-span-2">
                <a href="{{ url('/admin/events') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    Simpan
                </button>
            </div>
    </form>
</section>
