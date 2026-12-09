<section class="page">
    <div>
        <h1 class="page-title">Daily Report</h1>
        <p class="page-subtitle">{{ $planning->plan_date->format('d F Y') }}</p>
    </div>
    @if (session('status'))
        <p class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</p>
    @endif
    <form wire:submit="save" class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Jam</th>
                        <th>Task</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($planning->tasks as $task)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">{{ $task->time_start }} - {{ $task->time_end }}</td>
                            <td>{{ $task->task }}</td>
                            <td>
                                <select wire:model="tasksState.{{ $task->id }}.status" class="form-control w-auto">
                                    <option value="done">Done</option>
                                    <option value="partial">Partial</option>
                                    <option value="failed">Failed</option>
                                </select>
                            </td>
                            <td>
                                <textarea wire:model="tasksState.{{ $task->id }}.note" rows="2" class="form-control min-w-64"></textarea>
                                @error('tasksState.' . $task->id . '.note')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="table-empty">Belum ada task.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan Report
            </button>
        </div>
    </form>
</section>
