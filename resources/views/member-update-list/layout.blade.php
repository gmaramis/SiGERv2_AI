<x-admin-layout :title="trim($__env->yieldContent('title', 'Pemutakhiran Data'))">
    <div class="page">
        @if (session('status'))
            <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"
                role="status">
                <x-icon name="check" class="mt-0.5 size-4 shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @yield('content')
    </div>
</x-admin-layout>
