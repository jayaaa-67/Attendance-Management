<x-guest-layout>
    <h1 class="h4 mb-1">Konfirmasi Kata Sandi</h1>
    <p class="text-muted small mb-4">
        Ini adalah area aman. Masukkan kata sandi Anda untuk melanjutkan.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="mb-3">
            <x-input-label for="password" value="Kata Sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <x-primary-button class="w-100">
            Konfirmasi
        </x-primary-button>
    </form>
</x-guest-layout>
