<section class="page">
    <div>
        <h1 class="page-title">TIME Request</h1>
        <p class="page-subtitle">Tinjau permintaan anggota untuk bergabung ke TIME.</p>
    </div>
    <section class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Jemaat</th>
                        <th>TIME</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $request)
                        <tr>
                            <td>{{ $request->anggota?->nama ?? '-' }}</td>
                            <td>{{ $request->time?->nama_time ?? '-' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <button type="button" wire:click="approve({{ $request->id }})" class="font-medium text-emerald-700">Setujui
                                </button>
                                <button type="button" wire:click="reject({{ $request->id }})" wire:confirm="Tolak request ini?"
                                    class="row-action-danger ml-1">Tolak</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="table-empty">Belum ada request.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $requests->links() }}</div>
    </section>
</section>
