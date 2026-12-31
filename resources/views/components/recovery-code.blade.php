@if (session('recovery'))
    <x-alert type="warning" title="Recovery code: write it down now" {{ $attributes }}>
        Login ID <strong>{{ session('recovery')['login'] }}</strong>:
        <span class="my-1 block font-mono text-2xl font-extrabold tracking-widest select-all">{{ session('recovery')['code'] }}</span>
        It is shown only once and is needed to reset a forgotten password.
    </x-alert>
@endif
