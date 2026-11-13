@php
    $successMessage = session('success') ?? session('message');
    $errorMessage = session('error');
    $validationMessages = isset($errors) ? $errors->all() : [];
    $hasError = $errorMessage || count($validationMessages) > 0;
    $initialMessage = $hasError
        ? ($errorMessage ?: 'Data belum berhasil disimpan. Periksa kembali isian berikut:')
        : $successMessage;
@endphp

<div
    data-toast
    data-type="{{ $hasError ? 'error' : 'success' }}"
    @if (! $successMessage && ! $hasError) hidden @endif
    @class([
        'fixed right-4 top-20 z-50 flex w-[calc(100%-2rem)] max-w-sm items-start gap-3 rounded-xl border border-l-4 bg-white p-4 shadow-pop animate-fade-in',
        'hidden' => ! $successMessage && ! $hasError,
        'border-rose-200 border-l-rose-500' => $hasError,
        'border-emerald-200 border-l-emerald-500' => ! $hasError,
    ])
    role="{{ $hasError ? 'alert' : 'status' }}"
    aria-live="{{ $hasError ? 'assertive' : 'polite' }}"
>
    <span
        data-toast-icon="success"
        @if ($hasError) hidden @endif
        @class([
            'flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700',
            'hidden' => $hasError,
        ])
    >
        <x-icon name="check" class="size-4" />
    </span>
    <span
        data-toast-icon="error"
        @unless ($hasError) hidden @endunless
        @class([
            'flex size-8 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-700',
            'hidden' => ! $hasError,
        ])
    >
        <x-icon name="close" class="size-4" />
    </span>
    <div class="pt-1 text-sm text-slate-800">
        <p data-toast-message class="font-medium">{{ $initialMessage }}</p>
        @if (count($validationMessages))
            <ul class="mt-1 list-inside list-disc space-y-1">
                @foreach (array_unique($validationMessages) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
    </div>
    <button type="button" data-toast-dismiss aria-label="Tutup notifikasi" class="ml-auto rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"><x-icon name="close" class="size-4" /></button>
</div>

@once
    <script>
        (() => {
            const initializeToast = () => {
                const toast = document.querySelector('[data-toast]');

                if (!toast || toast.dataset.initialized) {
                    return;
                }

                toast.dataset.initialized = 'true';
                const message = toast.querySelector('[data-toast-message]');
                const successIcon = toast.querySelector('[data-toast-icon="success"]');
                const errorIcon = toast.querySelector('[data-toast-icon="error"]');
                let timeout;

                const hide = () => {
                    toast.hidden = true;
                    toast.classList.add('hidden');
                    window.clearTimeout(timeout);
                };

                const show = (event) => {
                    const detail = event.detail || {};

                    if (typeof detail.message !== 'string' || detail.message.trim() === '') {
                        return;
                    }

                    const isError = detail.type === 'error';
                    message.textContent = detail.message;
                    toast.dataset.type = isError ? 'error' : 'success';
                    toast.classList.toggle('border-rose-200', isError);
                    toast.classList.toggle('border-l-rose-500', isError);
                    toast.classList.toggle('border-emerald-200', !isError);
                    toast.classList.toggle('border-l-emerald-500', !isError);
                    toast.setAttribute('role', isError ? 'alert' : 'status');
                    toast.setAttribute('aria-live', isError ? 'assertive' : 'polite');
                    successIcon.hidden = isError;
                    errorIcon.hidden = !isError;
                    toast.hidden = false;
                    successIcon.classList.toggle('hidden', isError);
                    errorIcon.classList.toggle('hidden', !isError);
                    toast.classList.remove('hidden');
                    window.clearTimeout(timeout);
                    timeout = window.setTimeout(hide, 7000);
                };

                window.addEventListener('notify', show);
                toast.querySelector('[data-toast-dismiss]').addEventListener('click', hide);

                if (!toast.hidden) {
                    timeout = window.setTimeout(hide, 7000);
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initializeToast, { once: true });
            } else {
                initializeToast();
            }
        })();
    </script>
@endonce