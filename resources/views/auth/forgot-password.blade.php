<x-guest-layout title="Lupa Kata Sandi">
    <h1 class="h4 mb-1">Lupa Kata Sandi</h1>
    <p class="text-muted small mb-4">
        Masukkan email Anda. Kami akan mengirimkan tautan untuk membuat kata sandi baru.
    </p>

    <x-auth-session-status class="mb-3" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-3">
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-primary-button class="w-100">
            Kirim Tautan Reset
        </x-primary-button>

        <p class="text-center text-muted small mt-4 mb-0">
            <a class="text-decoration-none" href="{{ route('login') }}">Kembali ke halaman masuk</a>
        </p>
    </form>
</x-guest-layout>
