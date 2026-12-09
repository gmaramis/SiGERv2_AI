<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Rencana Harian</h1>
            <p class="page-subtitle">Kelola rencana harian dan task.</p>
        </div>
        <a href="{{ url('/admin/daily-plannings/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Rencana Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari rencana" aria-label="Cari rencana harian"
                class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th>Staff</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plannings as $planning)
                        <tr>
                            <td>{{ $planning->plan_date?->format('d F Y') }}</td>
                            <td>{{ $planning->plan_end?->format('d F Y') }}</td>
                            <td>{{ $planning->user?->name ?? '-' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/daily-plannings/' . $planning->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <a href="{{ url('/admin/daily-plannings/' . $planning->id . '/report') }}" class="row-action ml-1">Report</a>
                                <button type="button" wire:click="delete({{ $planning->id }})" wire:confirm="Hapus rencana ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="table-empty">Belum ada rencana harian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $plannings->links() }}</div>
    </section>
</section>
