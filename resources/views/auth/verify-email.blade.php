<x-guest-layout title="Verifikasi Email">
    <h1 class="h4 mb-1">Verifikasi Email</h1>
    <p class="text-muted small mb-4">
        Terima kasih sudah mendaftar. Verifikasi alamat email Anda melalui tautan yang kami kirimkan.
    </p>

    @if (session('status') == 'verification-link-sent')
        <x-alert type="success" class="py-2 px-3 small">
            Tautan verifikasi baru telah dikirim ke alamat email Anda.
        </x-alert>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>
                Kirim Ulang Email Verifikasi
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-link p-0 small text-decoration-none">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
