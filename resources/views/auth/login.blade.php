<x-layouts.guest title="Log in">
    <x-card>
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <x-field label="Email" name="email">
                <x-input name="email" type="email" :value="old('email')" autocomplete="username" inputmode="email" required autofocus />
            </x-field>

            <x-field label="Password" name="password">
                <x-input name="password" type="password" autocomplete="current-password" required />
            </x-field>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" checked class="size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                Keep me logged in on this device
            </label>

            <x-button class="w-full">Log in</x-button>
        </form>
    </x-card>
</x-layouts.guest>
