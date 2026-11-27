<x-app-layout>
    <x-slot name="header">
        <h1 class="h4 mb-0">Dashboard Admin</h1>
    </x-slot>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h5">Halo, {{ Auth::user()->name }}</h2>
                    <p class="text-muted mb-0">
                        Anda masuk sebagai Admin. Gunakan menu di atas untuk mengelola data karyawan dan absensi.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
