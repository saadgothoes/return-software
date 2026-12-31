@props(['url', 'autostart' => false])

<div data-scanner data-url="{{ $url }}" data-autostart="{{ $autostart ? 'true' : 'false' }}" {{ $attributes->merge(['class' => 'space-y-4']) }}>
    <div data-scanner-idle class="relative flex flex-col items-center gap-3 overflow-hidden rounded-3xl border-2 border-dashed border-indigo-200 bg-linear-to-br from-indigo-50 via-white to-fuchsia-50 px-6 py-10 text-center">
        <span class="flex size-16 items-center justify-center rounded-3xl bg-linear-to-br from-indigo-500 to-fuchsia-500 text-white shadow-xl shadow-indigo-500/30">
            <x-icon name="qr" class="size-8" />
        </span>
        <p class="font-bold text-slate-800">Ready to scan</p>
        <p class="max-w-xs text-sm text-slate-500">Open the camera and point it at the QR code on the parcel.</p>
    </div>

    <div data-scanner-viewport hidden class="relative overflow-hidden rounded-3xl bg-slate-950 shadow-2xl ring-4 ring-indigo-500/20">
        <video data-scanner-video playsinline muted class="aspect-square w-full object-cover md:aspect-video"></video>
        <div class="pointer-events-none absolute inset-[14%] md:inset-x-[30%] md:inset-y-[12%]">
            <span class="absolute top-0 left-0 size-10 rounded-tl-2xl border-t-4 border-l-4 border-white"></span>
            <span class="absolute top-0 right-0 size-10 rounded-tr-2xl border-t-4 border-r-4 border-white"></span>
            <span class="absolute bottom-0 left-0 size-10 rounded-bl-2xl border-b-4 border-l-4 border-white"></span>
            <span class="absolute right-0 bottom-0 size-10 rounded-br-2xl border-r-4 border-b-4 border-white"></span>
            <span class="absolute inset-x-3 h-0.5 animate-scan-line rounded-full bg-linear-to-r from-transparent via-fuchsia-400 to-transparent shadow-[0_0_14px_3px_rgba(232,121,249,0.7)]"></span>
        </div>
        <p class="absolute inset-x-0 bottom-3 text-center text-xs font-semibold text-white/85">Point the camera at the QR code</p>
        <button type="button" data-scanner-torch hidden class="absolute top-3 right-3 flex size-11 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur" aria-label="Toggle torch">
            <x-icon name="flash" />
        </button>
    </div>

    <p data-scanner-status hidden class="rounded-2xl bg-slate-50 px-4 py-3 text-sm" role="status"></p>

    <x-button type="button" data-scanner-start class="w-full py-4 text-lg">
        <x-icon name="camera" class="size-6" /> Scan QR with camera
    </x-button>

    <x-button type="button" variant="secondary" data-scanner-stop hidden class="w-full">
        <x-icon name="x" /> Stop camera
    </x-button>
</div>
