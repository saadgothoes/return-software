@props(['label', 'name', 'hint' => null])

<div {{ $attributes }}>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="mt-1.5 flex items-center gap-1 text-sm font-medium text-rose-600"><x-icon name="alert" class="size-4" />{{ $message }}</p>
    @enderror
</div>
