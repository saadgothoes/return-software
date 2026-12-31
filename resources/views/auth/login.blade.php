<x-layouts.guest title="Log in">
    <x-recovery-code class="mb-4" />

    <div class="rounded-3xl bg-white p-6 shadow-2xl shadow-indigo-950/30">
        <h2 class="text-lg font-bold text-slate-900">Welcome back 👋</h2>
        <p class="mb-5 text-sm text-slate-500">Log in to start scanning.</p>

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <x-field label="Login ID" name="email">
                <x-input name="email" :value="old('email')" autocomplete="username" autocapitalize="off" required autofocus />
            </x-field>

            <x-field label="Password" name="password">
                <x-input name="password" type="password" autocomplete="current-password" required />
            </x-field>

            <label class="flex items-center gap-2.5 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" checked class="size-4 rounded border-slate-300 accent-indigo-600">
                Keep me logged in on this device
            </label>

            <x-button class="w-full py-3.5">Log in <x-icon name="arrow-right" class="size-5" /></x-button>
        </form>

        <a href="{{ route('password.recover') }}" class="mt-4 block text-center text-sm font-semibold text-indigo-600">Forgot password?</a>
    </div>
</x-layouts.guest>
