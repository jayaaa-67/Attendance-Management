<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Attendance Management') }}</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body {
                background-color: #f4f6f9;
            }

            .navbar-brand-mark {
                width: 2rem;
                height: 2rem;
            }

            .card {
                border: 0;
                box-shadow: 0 .125rem .25rem rgba(0, 0, 0, .075);
            }

            .table > :not(caption) > * > * {
                vertical-align: middle;
            }
        </style>
        @stack('styles')
    </head>
    <body>
        @include('layouts.navigation')

        @isset($header)
            <header class="bg-white border-bottom py-3 mb-4">
                <div class="container">
                    {{ $header }}
                </div>
            </header>
        @endisset

        <main class="container pb-5">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            {{ $slot }}
        </main>

        <footer class="border-top bg-white py-3">
            <div class="container text-center text-muted small">
                &copy; {{ date('Y') }} {{ config('app.name', 'Attendance Management') }}
            </div>
        </footer>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        @stack('scripts')
    </body>
</html>
