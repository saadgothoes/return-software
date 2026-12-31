<x-layouts.guest title="Forgot password">
    <div class="rounded-3xl bg-white p-6 shadow-2xl shadow-indigo-950/30">
        <h2 class="text-lg font-bold text-slate-900">Forgot password</h2>
        <p class="mb-5 text-sm text-slate-500">Use your recovery code. No code? Ask your admin to set a new password.</p>

        <form method="POST" action="{{ route('password.recover.store') }}" class="space-y-4">
            @csrf

            <x-field label="Login ID" name="email">
                <x-input name="email" :value="old('email')" autocomplete="username" autocapitalize="off" required autofocus />
            </x-field>
            <x-field label="Recovery code" name="recovery_code">
                <x-input name="recovery_code" autocomplete="off" autocapitalize="characters" spellcheck="false" required />
            </x-field>
            <x-field label="New password" name="password" hint="At least 8 characters.">
                <x-input name="password" type="password" autocomplete="new-password" required />
            </x-field>
            <x-field label="New password again" name="password_confirmation">
                <x-input name="password_confirmation" type="password" autocomplete="new-password" required />
            </x-field>

            <x-button class="w-full py-3.5">Set new password</x-button>
        </form>

        <a href="{{ route('login') }}" class="mt-4 block text-center text-sm font-semibold text-indigo-600">Back to log in</a>
    </div>
</x-layouts.guest>
