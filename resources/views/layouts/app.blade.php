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

            .navbar-brand-text {
                max-width: 12rem;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            @media (max-width: 575.98px) {
                .navbar-brand-text {
                    max-width: 9rem;
                }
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
            <x-alert type="success" :message="session('success')" class="mb-3" />
            <x-alert type="danger" :message="session('error')" class="mb-3" />
            <x-alert type="warning" :message="session('warning')" class="mb-3" />

            {{ $slot }}
        </main>

        <footer class="border-top bg-white py-3">
            <div class="container text-center text-muted small">
                &copy; {{ date('Y') }} {{ config('app.name', 'Attendance Management') }}
            </div>
        </footer>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        @include('layouts.partials.form-scripts')
        @stack('scripts')
    </body>
</html>
