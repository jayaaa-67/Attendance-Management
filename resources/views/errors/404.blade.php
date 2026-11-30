@php($backUrl = auth()->check() ? route('dashboard') : route('login'))
@php($backLabel = auth()->check() ? 'Kembali ke Dashboard' : 'Masuk')

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>404 - Halaman Tidak Ditemukan | {{ config('app.name', 'Attendance Management') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
        <div class="min-vh-100 d-flex align-items-center py-4">
            <div class="container" style="max-width: 34rem;">
                <div class="card shadow-sm text-center">
                    <div class="card-body p-4 p-md-5">
                        <div class="display-4 fw-bold text-primary">404</div>
                        <h1 class="h4 mt-3">Halaman Tidak Ditemukan</h1>
                        <p class="text-muted mt-2 mb-4">
                            Halaman yang Anda cari tidak tersedia atau sudah dipindahkan.
                        </p>
                        <a href="{{ $backUrl }}" class="btn btn-primary">{{ $backLabel }}</a>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
