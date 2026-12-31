<x-layouts.app title="My Account">
    <x-page-header title="My Account" icon="edit" :subtitle="'Login ID: '.auth()->user()->email" />

    <x-recovery-code class="mb-5" />

    <x-card title="Change password" icon="edit" class="mb-5">
        <form method="POST" action="{{ route('account.password') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <x-field label="Current password" name="current_password">
                <x-input name="current_password" type="password" autocomplete="current-password" required />
            </x-field>
            <x-field label="New password" name="password" hint="At least 8 characters.">
                <x-input name="password" type="password" autocomplete="new-password" required />
            </x-field>
            <x-field label="New password again" name="password_confirmation">
                <x-input name="password_confirmation" type="password" autocomplete="new-password" required />
            </x-field>
            <x-button class="w-full">Change password</x-button>
        </form>
    </x-card>

    <x-card title="Recovery code" icon="bell" tone="amber">
        <p class="mb-4 text-sm text-slate-500">Get a new code to use if you forget your password. The old code stops working.</p>
        <form method="POST" action="{{ route('account.recovery-code') }}" class="space-y-4">
            @csrf
            <x-field label="Current password" name="code_password">
                <x-input name="code_password" type="password" autocomplete="current-password" required />
            </x-field>
            <x-button variant="secondary" class="w-full">Get new recovery code</x-button>
        </form>
    </x-card>
</x-layouts.app>
