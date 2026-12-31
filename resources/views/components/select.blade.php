@props(['name'])

<select data-dropdown id="{{ $name }}" name="{{ $name }}" @if ($errors->has($name)) aria-invalid="true" @endif
    {{ $attributes->merge(['class' => 'block w-full rounded-2xl border bg-slate-50/70 px-4 py-3 text-slate-900 transition focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-indigo-500/15 '.($errors->has($name) ? 'border-rose-400 bg-rose-50/50' : 'border-slate-200')]) }}>
    {{ $slot }}
</select>
