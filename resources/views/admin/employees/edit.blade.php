<x-app-layout title="Edit Karyawan">
    <x-slot name="header">
        <div>
            <h1 class="h4 mb-0">Edit Karyawan</h1>
            <p class="text-muted small mb-0">Perbarui data karyawan. Kata sandi diubah melalui fitur Reset Kata Sandi.</p>
        </div>
    </x-slot>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body p-4">
                    @include('admin.employees.partials.form', ['employee' => $employee])
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
