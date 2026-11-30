<section>
    <h2 class="h5">Informasi Profil</h2>
    <p class="text-muted small mb-4">Perbarui nama dan alamat email akun Anda.</p>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('patch')

        <div class="mb-3">
            <x-input-label for="name" value="Nama" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                :value="old('name', $user->name)"
                :class="$errors->has('name') ? 'is-invalid' : ''"
                required
                autofocus
                autocomplete="name"
            />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="mb-3">
            <x-input-label for="email" value="Email" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                :value="old('email', $user->email)"
                :class="$errors->has('email') ? 'is-invalid' : ''"
                required
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2">
                    <p class="small mb-1">
                        Alamat email Anda belum diverifikasi.
                        <button form="send-verification" class="btn btn-link p-0 small align-baseline">
                            Klik di sini untuk mengirim ulang email verifikasi.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <x-alert type="success" :dismissible="false" class="py-2 px-3 small mb-0">
                            Tautan verifikasi baru telah dikirim ke alamat email Anda.
                        </x-alert>
                    @endif
                </div>
            @endif
        </div>

        <div class="d-flex flex-wrap align-items-center gap-3">
            <x-primary-button>Simpan</x-primary-button>

            @if (session('status') === 'profile-updated')
                <x-alert type="success" :dismissible="false" class="py-2 px-3 small mb-0">
                    Profil berhasil diperbarui.
                </x-alert>
            @endif
        </div>
    </form>
</section>
