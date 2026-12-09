@props(['name', 'label', 'hint' => null, 'required' => false])

<div {{ $attributes }}>
    <label for="{{ $name }}" class="form-label">{{ $label }}@if ($required)
            <span class="ml-0.5 text-rose-500">*</span>
        @endif
    </label>
    {{ $slot }}
    @if ($hint && !$errors->has($name))
        <p class="form-hint">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
