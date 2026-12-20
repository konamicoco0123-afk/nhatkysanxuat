<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Nhật ký sản xuất VietGAP') }}</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-light">
        <main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
            <div class="w-100" style="max-width: 28rem">
                <a class="d-block text-center text-success fw-semibold fs-4 text-decoration-none mb-4" href="/">
                    Nhật ký sản xuất VietGAP
                </a>
                <div class="card shadow-sm">
                    <div class="card-body p-4 p-sm-5">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </main>
    </body>
</html>
