<table class="w-full text-sm border border-gray-300">
    <thead class="bg-gray-800">
        <tr>
            <th class="border px-2 py-2 text-left text-white">Jam</th>
            <th class="border px-2 py-2 text-left text-white">Task</th>
            <th class="border px-2 py-2 text-left text-white">Status</th>
            <th class="border px-2 py-2 text-left text-white">Catatan</th>
        </tr>
    </thead>

    <tbody>
        @foreach ($tasks as $task)
            <tr class="odd:bg-gray-50">
                {{-- JAM --}}
                <td class="border px-2 py-2 whitespace-nowrap">
                    {{ $task->time_start }} - {{ $task->time_end }}
                </td>

                {{-- TASK --}}
                <td class="border px-2 py-2">
                    {{ $task->task }}
                </td>

                {{-- STATUS --}}
                <td class="border px-2 py-2">
                    <div class="flex gap-2">
                        <button type="button" wire:click="$set('tasksState.{{ $task->id }}.status', 'done')"
                            class="px-3 py-1 text-xs rounded-md border
            {{ ($tasksState[$task->id]['status'] ?? '') === 'done' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                            Done
                        </button>

                        <button type="button" wire:click="$set('tasksState.{{ $task->id }}.status', 'failed')"
                            class="px-3 py-1 text-xs rounded-md border
            {{ ($tasksState[$task->id]['status'] ?? '') === 'failed' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                            Failed
                        </button>

                        <button type="button" wire:click="$set('tasksState.{{ $task->id }}.status', 'partial')"
                            class="px-3 py-1 text-xs rounded-md border
            {{ ($tasksState[$task->id]['status'] ?? '') === 'partial' ? 'bg-yellow-500 text-white' : 'bg-gray-200 text-gray-700' }}">
                            Partial
                        </button>
                    </div>
                </td>




                {{-- CATATAN --}}
                <td class="border px-2 py-2">
                    <textarea wire:model.defer="tasksState.{{ $task->id }}.note" rows="2"
                        class="w-full border rounded px-2 py-1 text-sm text-gray-800 bg-white
                               focus:ring focus:ring-brand-300"
                        placeholder="Catatan jika perlu..."></textarea>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
