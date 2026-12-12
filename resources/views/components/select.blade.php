@props(['name'])

<select id="{{ $name }}" name="{{ $name }}" @if ($errors->has($name)) aria-invalid="true" @endif
    {{ $attributes->merge(['class' => 'block w-full rounded-xl border bg-white px-3.5 py-3 text-slate-900 shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-500 '.($errors->has($name) ? 'border-red-400' : 'border-slate-300')]) }}>
    {{ $slot }}
</select>
