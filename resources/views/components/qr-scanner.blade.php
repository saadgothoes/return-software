@props(['url', 'autostart' => false])

<div data-scanner data-url="{{ $url }}" data-autostart="{{ $autostart ? 'true' : 'false' }}" {{ $attributes->merge(['class' => 'space-y-3']) }}>
    <div data-scanner-viewport class="relative hidden overflow-hidden rounded-2xl bg-slate-900">
        <video data-scanner-video playsinline muted class="aspect-square w-full object-cover md:aspect-video"></video>
        <button type="button" data-scanner-torch class="absolute right-3 top-3 hidden size-11 items-center justify-center rounded-full bg-black/50 text-white" aria-label="Toggle torch">
            <x-icon name="flash" />
        </button>
    </div>

    <p data-scanner-status class="hidden text-sm" role="status"></p>

    <x-button type="button" data-scanner-start class="w-full py-4">
        <x-icon name="camera" class="size-6" /> Scan QR with camera
    </x-button>

    <x-button type="button" variant="secondary" data-scanner-stop class="hidden w-full">
        <x-icon name="x" /> Stop camera
    </x-button>
</div>
