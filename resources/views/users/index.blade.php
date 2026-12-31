<x-layouts.app title="Users">
    <x-page-header title="Users" icon="products" subtitle="Admin panel. Each user has their own products, stock and scans." />

    <x-recovery-code class="mb-5" />

    <x-card title="Add a user" icon="plus" class="mb-5">
        <form method="POST" action="{{ route('users.store') }}" class="space-y-4" autocomplete="off">
            @csrf
            <x-field label="Name" name="name">
                <x-input name="name" :value="old('name')" required />
            </x-field>
            <x-field label="Login ID" name="email">
                <x-input name="email" :value="old('email')" autocapitalize="off" autocomplete="off" required />
            </x-field>
            <x-field label="Password" name="password" hint="At least 8 characters.">
                <x-input name="password" type="password" autocomplete="new-password" required />
            </x-field>
            <x-button class="w-full">Create user</x-button>
        </form>
    </x-card>

    <x-card title="All users" icon="products" :padded="false">
        <ul class="divide-y divide-slate-100">
            @foreach ($users as $user)
                @php($bag = $errors->getBag('user'.$user->id))
                <li class="px-5 py-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ $user->name }} @if ($user->is_admin) <x-badge tone="violet">Admin</x-badge> @endif</p>
                            <p class="truncate text-xs text-slate-500">Login ID: {{ $user->email }}</p>
                        </div>
                        @unless ($user->is(auth()->user()))
                            <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Remove this user?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-xl bg-rose-50 px-3 py-1.5 text-sm font-semibold text-rose-700 hover:bg-rose-100">Remove</button>
                            </form>
                        @endunless
                    </div>

                    @unless ($user->is(auth()->user()))
                        <details class="mt-3" @if ($bag->any()) open @endif>
                            <summary class="cursor-pointer text-sm font-semibold text-indigo-600">Set new password</summary>
                            <form method="POST" action="{{ route('users.password', $user) }}" class="mt-2 flex gap-2">
                                @csrf
                                @method('PUT')
                                <input type="password" name="password" minlength="8" required autocomplete="new-password" aria-label="New password for {{ $user->name }}" placeholder="New password"
                                       class="block w-full min-w-0 rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-2.5">
                                <x-button variant="secondary" class="px-4 py-2.5 text-sm">Save</x-button>
                            </form>
                            @if ($bag->any())
                                <p class="mt-1.5 text-sm font-medium text-rose-600">{{ $bag->first() }}</p>
                            @endif
                        </details>
                    @endunless
                </li>
            @endforeach
        </ul>
    </x-card>
</x-layouts.app>
