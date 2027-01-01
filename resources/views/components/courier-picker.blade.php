@props(['platforms', 'selected' => null])

@php
    $checked = [
        'daraz' => 'peer-checked:bg-linear-to-br peer-checked:from-orange-500 peer-checked:to-orange-600 peer-checked:text-white peer-checked:shadow-orange-500/30 peer-checked:ring-orange-500',
        'digidukaan' => 'peer-checked:bg-linear-to-br peer-checked:from-emerald-500 peer-checked:to-emerald-700 peer-checked:text-white peer-checked:shadow-emerald-500/30 peer-checked:ring-emerald-500',
        'markaz' => 'peer-checked:bg-linear-to-br peer-checked:from-violet-500 peer-checked:to-purple-600 peer-checked:text-white peer-checked:shadow-violet-500/30 peer-checked:ring-violet-500',
    ];
@endphp

<fieldset>
    <legend class="mb-1.5 block text-sm font-semibold text-slate-700">Courier</legend>
    <div class="grid grid-cols-3 gap-2.5">
        @foreach ($platforms as $platform)
            <label class="cursor-pointer">
                <input type="radio" name="platform" value="{{ $platform->value }}" class="peer sr-only" required @checked($selected === $platform->value)>
                <span class="block rounded-2xl bg-slate-50 px-1 py-4 text-center text-sm font-bold text-slate-700 ring-1 ring-slate-200 transition peer-checked:shadow-lg peer-focus-visible:ring-4 {{ $checked[$platform->value] }}">{{ $platform->label() }}</span>
            </label>
        @endforeach
    </div>
    @error('platform')
        <p class="mt-1.5 text-sm font-medium text-rose-600">{{ $message }}</p>
    @enderror
</fieldset>
