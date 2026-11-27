<x-guest-layout>
    <h1 class="h4 mb-1">Masuk</h1>
    <p class="text-muted small mb-4">Gunakan email dan kata sandi akun Anda.</p>

    <x-auth-session-status class="mb-3" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="mb-3">
            <x-input-label for="password" value="Kata Sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="form-check">
                <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
                <label for="remember_me" class="form-check-label small text-muted">Ingat saya</label>
            </div>

            @if (Route::has('password.request'))
                <a class="small text-decoration-none" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <x-primary-button class="w-100 mt-4">
            Masuk
        </x-primary-button>

        @if (Route::has('register'))
            <p class="text-center text-muted small mt-4 mb-0">
                Belum punya akun?
                <a class="text-decoration-none" href="{{ route('register') }}">Daftar</a>
            </p>
        @endif
    </form>
</x-guest-layout>
