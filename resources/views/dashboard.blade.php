<x-app-layout>
    <x-slot name="header">
        <h1 class="h4 mb-0">Dashboard</h1>
    </x-slot>

    <div class="card">
        <div class="card-body p-4">
            <p class="mb-1 text-muted">Selamat datang, {{ Auth::user()->name }}.</p>
            <p class="mb-0">Anda berhasil masuk ke aplikasi.</p>
        </div>
    </div>
</x-app-layout>
