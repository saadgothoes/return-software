@props(['title' => null])

<x-layouts.document :title="$title">
    <main class="mx-auto flex min-h-screen w-full max-w-sm flex-col justify-center px-4 py-10">
        <div class="mb-8 flex flex-col items-center gap-3 text-center">
            <img src="{{ asset('icons/icon-192.png') }}" alt="" class="size-16 rounded-2xl shadow-sm">
            <h1 class="text-xl font-semibold">{{ config('app.name') }}</h1>
        </div>

        {{ $slot }}

        <button type="button" data-install class="mx-auto mt-6 hidden items-center gap-1.5 text-sm font-medium text-brand-700">
            <x-icon name="download" class="size-4" /> Install app on this device
        </button>
    </main>
</x-layouts.document>
