@php($isEdit = isset($employee))

<form method="POST" action="{{ $isEdit ? route('admin.employees.update', $employee) : route('admin.employees.store') }}">
    @csrf
    @if ($isEdit)
        @method('put')
    @endif

    <div class="row g-3">
        <div class="col-md-6">
            <label for="name" class="form-label fw-semibold">Nama</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name', $employee->name ?? '') }}"
                class="form-control @error('name') is-invalid @enderror"
                required
                autofocus
                autocomplete="name"
            >
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="email" class="form-label fw-semibold">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email', $employee->email ?? '') }}"
                class="form-control @error('email') is-invalid @enderror"
                required
                autocomplete="email"
            >
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="nip" class="form-label fw-semibold">NIP</label>
            <input
                id="nip"
                type="text"
                name="nip"
                value="{{ old('nip', $employee->nip ?? '') }}"
                class="form-control @error('nip') is-invalid @enderror"
                autocomplete="off"
            >
            @error('nip')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="jabatan" class="form-label fw-semibold">Jabatan</label>
            <input
                id="jabatan"
                type="text"
                name="jabatan"
                value="{{ old('jabatan', $employee->jabatan ?? '') }}"
                class="form-control @error('jabatan') is-invalid @enderror"
                autocomplete="organization-title"
            >
            @error('jabatan')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="no_hp" class="form-label fw-semibold">No. HP</label>
            <input
                id="no_hp"
                type="text"
                name="no_hp"
                value="{{ old('no_hp', $employee->no_hp ?? '') }}"
                class="form-control @error('no_hp') is-invalid @enderror"
                inputmode="tel"
                autocomplete="tel"
            >
            @error('no_hp')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label fw-semibold">Peran</label>
            <input type="text" class="form-control" value="Karyawan" disabled>
            <div class="form-text">Peran karyawan otomatis dan tidak dapat diubah dari form.</div>
        </div>

        @unless ($isEdit)
            <div class="col-12">
                <hr class="my-2">
                <h2 class="h6 mt-2">Kata Sandi Awal</h2>
            </div>

            <div class="col-md-6">
                <label for="password" class="form-label fw-semibold">Kata Sandi</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    required
                    minlength="8"
                    autocomplete="new-password"
                >
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Kata Sandi</label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    class="form-control"
                    required
                    minlength="8"
                    autocomplete="new-password"
                >
            </div>
        @endunless
    </div>

    <div class="d-flex flex-wrap gap-2 mt-4">
        <button type="submit" class="btn btn-primary">
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Karyawan' }}
        </button>
        <a href="{{ route('admin.employees.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
