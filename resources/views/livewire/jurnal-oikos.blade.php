<section class="page">
    <div>
        <h1 class="page-title">Jurnal OIKOS</h1>
        <p class="page-subtitle">{{ $oikos->nama }}</p>
    </div>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label class="form-label">Hari/Tanggal</label>
            <input type="date" wire:model="tgl_jurnal" required class="form-control">
        </div>
        <div class="flex items-end gap-5">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="a"> Doa 5 jari
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="b"> Doa syafaat
            </label>
        </div>
        @foreach ([
            ['c', 'Tindakan cinta OIKOS'],
            ['d', 'Tindakan peduli OIKOS'],
            ['e', 'Tindakan perawatan OIKOS'],
        ] as [$field, $label])
            <div>
                <label class="form-label">{{ $label }}</label>
                <textarea wire:model="{{ $field }}" maxlength="255" class="form-control"></textarea>
            </div>
        @endforeach
        <div class="sm:col-span-2">
            <fieldset>
                <legend class="form-label">Respon</legend>
                <div class="mt-2 grid gap-2">
                    @foreach ([
                        'a' => 'Sikap bermusuhan',
                        'b' => 'Netral',
                        'c' => 'Tertarik',
                        'd' => 'Tertarik murni',
                        'e' => 'Keputusan menerima Kristus',
                    ] as $value => $label)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="radio" wire:model="f" value="{{ $value }}">{{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>
        <label class="flex items-center gap-2 text-sm sm:col-span-2">
            <input type="checkbox" wire:model.live="kegiatan"> Sudah dilakukan kegiatan cinta dan peduli OIKOS
        </label>
        @if (!$kegiatan)
            <div class="sm:col-span-2">
                <label class="form-label">Alasan/penghalang</label>
                <textarea wire:model="penghalang" maxlength="255" class="form-control"></textarea>
            </div>
        @endif
        <div class="flex justify-end sm:col-span-2">
            <button type="submit" class="btn-primary">{{ $jurnalId ? 'Perbarui Jurnal' : 'Simpan Jurnal' }}</button>
        </div>
    </form>
    <section class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Respon</th>
                        <th>Kegiatan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($journals as $journal)
                        <tr>
                            <td>{{ $journal->tgl_jurnal }}</td>
                            <td>{{ strtoupper($journal->f) }}</td>
                            <td>{{ $journal->kegiatan ? 'Sudah' : 'Belum' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <button type="button" wire:click="delete({{ $journal->id }})" wire:confirm="Hapus jurnal ini?"
                                    class="font-medium text-rose-600">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="table-empty">Belum ada jurnal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</section>
