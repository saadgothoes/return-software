@props(['title' => null])

<x-layouts.document :title="$title">
    <div class="relative min-h-screen overflow-hidden bg-linear-to-br from-indigo-600 via-violet-600 to-fuchsia-500">
        <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-white/10 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-24 size-96 rounded-full bg-fuchsia-300/25 blur-3xl"></div>

        <main class="relative mx-auto flex min-h-screen w-full max-w-sm flex-col justify-center px-5 py-10">
            <div class="mb-8 flex flex-col items-center gap-3 text-center text-white">
                <img src="{{ asset('icons/icon-192.png') }}" alt="" class="size-20 rounded-3xl shadow-2xl ring-4 ring-white/30">
                <h1 class="text-2xl font-extrabold tracking-tight">{{ config('app.name') }}</h1>
                <p class="text-sm text-white/80">Scan parcels. Track stock. Stay sorted.</p>
            </div>

            {{ $slot }}

            <button type="button" data-install hidden class="mx-auto mt-6 inline-flex items-center gap-1.5 rounded-full bg-white/15 px-4 py-2 text-sm font-semibold text-white ring-1 ring-white/30">
                <x-icon name="download" class="size-4" /> Install app on this device
            </button>
        </main>
    </div>
</x-layouts.document>
