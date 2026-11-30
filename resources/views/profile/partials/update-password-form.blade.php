<section>
    <h2 class="h5">Ubah Kata Sandi</h2>
    <p class="text-muted small mb-4">Gunakan kata sandi yang panjang dan sulit ditebak agar akun tetap aman.</p>

    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')

        <div class="mb-3">
            <x-input-label for="update_password_current_password" value="Kata Sandi Saat Ini" />
            <x-text-input
                id="update_password_current_password"
                name="current_password"
                type="password"
                :class="$errors->updatePassword->has('current_password') ? 'is-invalid' : ''"
                required
                autocomplete="current-password"
            />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div class="mb-3">
            <x-input-label for="update_password_password" value="Kata Sandi Baru" />
            <x-text-input
                id="update_password_password"
                name="password"
                type="password"
                :class="$errors->updatePassword->has('password') ? 'is-invalid' : ''"
                required
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->updatePassword->get('password')" />
        </div>

        <div class="mb-3">
            <x-input-label for="update_password_password_confirmation" value="Konfirmasi Kata Sandi Baru" />
            <x-text-input
                id="update_password_password_confirmation"
                name="password_confirmation"
                type="password"
                :class="$errors->updatePassword->has('password_confirmation') ? 'is-invalid' : ''"
                required
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>

        <div class="d-flex flex-wrap align-items-center gap-3">
            <x-primary-button>Simpan</x-primary-button>

            @if (session('status') === 'password-updated')
                <x-alert type="success" :dismissible="false" class="py-2 px-3 small mb-0">
                    Kata sandi berhasil diperbarui.
                </x-alert>
            @endif
        </div>
    </form>
</section>
