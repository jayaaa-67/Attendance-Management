@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ filled($title) ? $title.' | ' : '' }}{{ config('app.name', 'Attendance Management') }}</title>

        <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body {
                background-color: #f4f6f9;
            }

            .app-logo {
                display: inline-block;
                width: auto;
                height: 2rem;
                max-width: 100%;
                object-fit: contain;
            }

            .app-logo-lg {
                height: 3rem;
            }
        </style>
    </head>
    <body>
        <div class="min-vh-100 d-flex align-items-center py-4">
            <div class="container" style="max-width: 28rem;">
                <div class="text-center mb-4">
                    <a href="{{ url('/') }}" class="text-decoration-none d-inline-flex flex-wrap align-items-center justify-content-center gap-2">
                        <x-application-logo class="app-logo app-logo-lg" />
                        <span class="h5 mb-0 text-dark fw-semibold">{{ config('app.name', 'Attendance Management') }}</span>
                    </a>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <x-alert type="success" :message="session('success')" class="mb-3" />
                        <x-alert type="danger" :message="session('error')" class="mb-3" />
                        <x-alert type="warning" :message="session('warning')" class="mb-3" />

                        {{ $slot }}
                    </div>
                </div>

                <p class="text-center text-muted small mt-4 mb-0">Sistem Pencatatan Absensi Karyawan</p>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        @include('layouts.partials.form-scripts')
        @stack('scripts')
    </body>
</html>
