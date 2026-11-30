<x-app-layout title="Tambah Karyawan">
    <x-slot name="header">
        <div>
            <h1 class="h4 mb-0">Tambah Karyawan</h1>
            <p class="text-muted small mb-0">Buat akun karyawan baru. Peran otomatis Karyawan.</p>
        </div>
    </x-slot>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body p-4">
                    @include('admin.employees.partials.form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
